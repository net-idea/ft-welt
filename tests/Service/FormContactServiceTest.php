<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\FormContactEntity;
use App\Service\FormChallengeService;
use App\Service\FormContactService;
use App\Service\MailManService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Form\Extension\Csrf\CsrfExtension;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Security\Csrf\CsrfTokenManager;
use Symfony\Component\Validator\Validation;

class FormContactServiceTest extends TestCase
{
    public function testGetFormReturnsInterface(): void
    {
        $stack = new RequestStack();
        $svc = $this->makeService($stack);
        $form = $svc->getForm();
        $this->assertInstanceOf(\Symfony\Component\Form\FormInterface::class, $form);
    }

    public function testHandleReturnsNullForInvalidFormSubmission(): void
    {
        $stack = new RequestStack();
        $session = new Session(new MockArraySessionStorage());
        $session->start();
        $request = new Request();
        $request->setSession($session);
        $stack->push($request);

        $svc = $this->makeService($stack);
        $form = $svc->getForm();

        // Submit form directly with empty data (avoiding handleRequest in unit tests)
        $form->submit([
            'name'    => '',
            'email'   => '',
            'message' => '',
            'consent' => false,
        ]);

        // Form should be submitted but invalid
        $this->assertTrue($form->isSubmitted());
        $this->assertFalse($form->isValid(), 'Form should be invalid with empty required fields');
        $this->assertGreaterThan(0, count($form->getErrors(true)));
    }

    public function testHoneypotFieldsExistInForm(): void
    {
        $stack = new RequestStack();
        $session = new Session(new MockArraySessionStorage());
        $session->start();
        $request = new Request();
        $request->setSession($session);
        $stack->push($request);

        $svc = $this->makeService($stack);
        $form = $svc->getForm();

        // Check that honeypot fields exist in the form
        $this->assertTrue($form->has('website'), 'Form should have website honeypot field');
        $this->assertTrue(
            $form->has('emailrep'),
            'Form should have emailrep honeypot field (via entity)',
        );

        // Submit with honeypot filled
        $form->submit([
            'name'    => 'Spammer',
            'email'   => 'spam@example.com',
            'phone'   => '123',
            'message' => 'This is a spam message',
            'consent' => true,
            'website' => 'http://spam-site.com', // Honeypot filled!
        ]);

        // Form should still be valid (honeypot doesn't invalidate the form)
        $this->assertTrue($form->isSubmitted());
        // The honeypot detection happens in the service handle() method, not in form validation
    }

    public function testFormAcceptsValidData(): void
    {
        $stack = new RequestStack();
        $session = new Session(new MockArraySessionStorage());
        $session->start();
        $request = new Request();
        $request->setSession($session);
        $stack->push($request);

        $svc = $this->makeService($stack);
        $form = $svc->getForm();

        // Submit with valid data
        $form->submit([
            'name'    => 'John Doe',
            'email'   => 'john@example.com',
            'message' => 'Valid message with more than 10 chars',
            'consent' => true,
        ]);

        // Form should be valid
        $this->assertTrue($form->isSubmitted());
        $this->assertTrue(
            $form->isValid(),
            'Form should be valid with correct data. Errors: ' . (string) $form->getErrors(true, false),
        );
    }

    public function testFormWithOptionalPhoneField(): void
    {
        $stack = new RequestStack();
        $session = new Session(new MockArraySessionStorage());
        $session->start();
        $request = new Request();
        $request->setSession($session);
        $stack->push($request);

        $svc = $this->makeService($stack);
        $form = $svc->getForm();

        // Submit without phone (which is optional)
        $form->submit([
            'name'    => 'John Doe',
            'email'   => 'john@example.com',
            'message' => 'Valid message with more than 10 chars',
            'consent' => true,
        ]);

        // Form should be valid even without phone
        $this->assertTrue($form->isSubmitted());
        $this->assertTrue($form->isValid(), 'Form should be valid without optional phone field');

        $data = $form->getData();
        $this->assertInstanceOf(FormContactEntity::class, $data);
        $this->assertEmpty($data->getPhone());
    }

    public function testFormWithCopyCheckbox(): void
    {
        $stack = new RequestStack();
        $session = new Session(new MockArraySessionStorage());
        $session->start();
        $request = new Request();
        $request->setSession($session);
        $stack->push($request);

        $svc = $this->makeService($stack);
        $form = $svc->getForm();

        // Submit with copy checkbox checked
        $form->submit([
            'name'    => 'John Doe',
            'email'   => 'john@example.com',
            'phone'   => '123456',
            'message' => 'Valid message with more than 10 chars',
            'consent' => true,
            'copy'    => true,
        ]);

        // Form should be valid
        $this->assertTrue($form->isSubmitted());
        $this->assertTrue($form->isValid());

        $data = $form->getData();
        $this->assertInstanceOf(FormContactEntity::class, $data);
        $this->assertTrue($data->getCopy(), 'Copy checkbox should be checked');
    }

    public function testFormValidationForAllRequiredFields(): void
    {
        $stack = new RequestStack();
        $session = new Session(new MockArraySessionStorage());
        $session->start();
        $request = new Request();
        $request->setSession($session);
        $stack->push($request);

        $svc = $this->makeService($stack);
        $form = $svc->getForm();

        // Submit empty form
        $form->submit([
            'name'    => '',
            'email'   => '',
            'message' => '',
            'consent' => false,
        ]);

        $this->assertFalse($form->isValid());

        // Count errors only for required fields (name, email, message, consent)
        // Don't count honeypot fields (website, emailrep)
        $errorCount = 0;

        foreach (['name', 'email', 'message', 'consent'] as $field) {
            if ($form->has($field) && count($form->get($field)->getErrors()) > 0) {
                $errorCount++;
            }
        }

        $this->assertSame(
            4,
            $errorCount,
            'Should have exactly 4 validation errors for required fields',
        );
    }

    public function testFormValidationForInvalidEmail(): void
    {
        $stack = new RequestStack();
        $session = new Session(new MockArraySessionStorage());
        $session->start();
        $request = new Request();
        $request->setSession($session);
        $stack->push($request);

        $svc = $this->makeService($stack);
        $form = $svc->getForm();

        $form->submit([
            'name'    => 'John Doe',
            'email'   => 'invalid-email',
            'message' => 'Valid message',
            'consent' => true,
        ]);

        $this->assertFalse($form->isValid());
        $emailErrors = $form->get('email')->getErrors();
        $this->assertGreaterThan(0, count($emailErrors));
    }

    public function testFormValidationForShortMessage(): void
    {
        $stack = new RequestStack();
        $session = new Session(new MockArraySessionStorage());
        $session->start();
        $request = new Request();
        $request->setSession($session);
        $stack->push($request);

        $svc = $this->makeService($stack);
        $form = $svc->getForm();

        $form->submit([
            'name'    => 'John Doe',
            'email'   => 'john@example.com',
            'message' => 'Short', // Less than 10 characters
            'consent' => true,
        ]);

        $this->assertFalse($form->isValid());
        $messageErrors = $form->get('message')->getErrors();
        $this->assertGreaterThan(0, count($messageErrors));
    }

    public function testHandleAjaxAcceptsJsonPayload(): void
    {
        $stack = new RequestStack();
        $session = new Session(new MockArraySessionStorage());
        $session->start();

        $request = new Request(
            server: [
                'CONTENT_TYPE'    => 'application/json',
                'HTTP_HOST'       => '127.0.0.1',
                'REMOTE_ADDR'     => '127.0.0.1',
                'HTTP_USER_AGENT' => 'PHPUnit',
            ],
            content: (string) json_encode([
                'form_contact' => [
                    'name'    => 'JSON User',
                    'email'   => 'json@example.com',
                    'message' => 'Valid JSON message with more than ten characters.',
                    'consent' => true,
                    'copy'    => true,
                ],
            ], JSON_THROW_ON_ERROR),
        );
        $request->setSession($session);
        $stack->push($request);

        $mailMan = $this->createMock(MailManService::class);
        $mailMan->expects($this->once())->method('sendContactForm');

        $svc = $this->makeServiceWithMocks($stack, $mailMan);
        $response = $svc->handleAjax();
        $payload = json_decode($response->getContent(), true);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('success', $payload['status']);
        $this->assertSame('sent', $payload['code']);
    }

    public function testHandleAjaxRejectsInvalidJsonPayload(): void
    {
        $stack = new RequestStack();
        $session = new Session(new MockArraySessionStorage());
        $session->start();

        $request = new Request(
            server: ['CONTENT_TYPE' => 'application/json'],
            content: '{invalid-json}',
        );
        $request->setSession($session);
        $stack->push($request);

        $svc = $this->makeService($stack);
        $response = $svc->handleAjax();
        $payload = json_decode($response->getContent(), true);

        $this->assertSame(400, $response->getStatusCode());
        $this->assertSame('error', $payload['status']);
        $this->assertSame('json', $payload['code']);
    }

    public function testHandleAjaxReturnsSuccessWhenMailTransportFailsAfterStorage(): void
    {
        $stack = new RequestStack();
        $session = new Session(new MockArraySessionStorage());
        $session->start();

        $request = new Request(
            server: [
                'CONTENT_TYPE'    => 'application/json',
                'HTTP_HOST'       => '127.0.0.1',
                'REMOTE_ADDR'     => '127.0.0.1',
                'HTTP_USER_AGENT' => 'PHPUnit',
            ],
            content: (string) json_encode([
                'form_contact' => [
                    'name'    => 'Retry User',
                    'email'   => 'retry@example.com',
                    'message' => 'This request should still succeed even if mail fails.',
                    'consent' => true,
                    'copy'    => true,
                ],
            ], JSON_THROW_ON_ERROR),
        );
        $request->setSession($session);
        $stack->push($request);

        $mailMan = $this->createMock(MailManService::class);
        $mailMan->expects($this->once())
            ->method('sendContactForm')
            ->willThrowException(new TransportException('SMTP unavailable'));

        $svc = $this->makeServiceWithMocks($stack, $mailMan);
        $response = $svc->handleAjax();
        $payload = json_decode($response->getContent(), true);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('success', $payload['status']);
        $this->assertSame('stored', $payload['code']);
    }

    public function testHandleAjaxQuarantinesSubmissionThatFailsTheChallenge(): void
    {
        $stack = $this->makeJsonRequestStack([
            'name'    => 'Bot User',
            'email'   => 'bot@example.com',
            'message' => 'Valid looking message without a solved challenge.',
            'consent' => true,
            'copy'    => true,
        ]);

        $mailMan = $this->createMock(MailManService::class);
        $mailMan->expects($this->never())->method('sendContactForm');

        $challenges = $this->createStub(FormChallengeService::class);
        $challenges->method('verify')->willReturn(FormChallengeService::FAILURE_POW_MISSING);
        $challenges->method('issue')->willReturn('next-challenge');

        $stored = null;
        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects($this->once())
            ->method('persist')
            ->willReturnCallback(static function (object $entity) use (&$stored): void {
                $stored = $entity;
            });

        $svc = new FormContactService($this->makeFormFactory(), $stack, $mailMan, $em, new NullLogger(), $challenges);
        $response = $svc->handleAjax();
        $payload = json_decode($response->getContent(), true);

        // The sender gets the regular answer
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('success', $payload['status']);
        $this->assertSame('sent', $payload['code']);
        $this->assertSame('next-challenge', $payload['challenge']);

        $this->assertInstanceOf(FormContactEntity::class, $stored);
        $this->assertTrue($stored->isQuarantined());
        $this->assertSame('pow_missing', $stored->getQuarantineReason());
    }

    public function testHandleAjaxQuarantinesSubmissionWithFilledHoneypot(): void
    {
        $stack = $this->makeJsonRequestStack([
            'name'     => 'Bot User',
            'email'    => 'bot@example.com',
            'message'  => 'Valid looking message with a filled trap field.',
            'consent'  => true,
            'emailrep' => 'bot@example.com',
        ]);

        $mailMan = $this->createMock(MailManService::class);
        $mailMan->expects($this->never())->method('sendContactForm');

        $stored = null;
        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects($this->once())
            ->method('persist')
            ->willReturnCallback(static function (object $entity) use (&$stored): void {
                $stored = $entity;
            });

        // The challenge itself is fine here: the honeypot alone must be enough
        $challenges = $this->createStub(FormChallengeService::class);

        $svc = new FormContactService($this->makeFormFactory(), $stack, $mailMan, $em, new NullLogger(), $challenges);
        $payload = json_decode($svc->handleAjax()->getContent(), true);

        $this->assertSame('sent', $payload['code']);
        $this->assertInstanceOf(FormContactEntity::class, $stored);
        $this->assertTrue($stored->isQuarantined());
        $this->assertSame('honeypot', $stored->getQuarantineReason());
    }

    public function testHandleAjaxDeliversSubmissionThatPassesAllChecks(): void
    {
        $stack = $this->makeJsonRequestStack([
            'name'    => 'Real User',
            'email'   => 'real@example.com',
            'message' => 'A genuine request about new windows.',
            'consent' => true,
        ]);

        $mailMan = $this->createMock(MailManService::class);
        $mailMan->expects($this->once())
            ->method('sendContactForm')
            ->with($this->callback(static fn (FormContactEntity $contact): bool => !$contact->isQuarantined()
                && null === $contact->getQuarantineReason()));

        $svc = $this->makeServiceWithMocks($stack, $mailMan);

        $this->assertSame('sent', json_decode($svc->handleAjax()->getContent(), true)['code']);
    }

    /**
     * @param array<string, mixed> $formData
     */
    private function makeJsonRequestStack(array $formData): RequestStack
    {
        $session = new Session(new MockArraySessionStorage());
        $session->start();

        $request = new Request(
            server: [
                'CONTENT_TYPE'    => 'application/json',
                'HTTP_HOST'       => '127.0.0.1',
                'REMOTE_ADDR'     => '127.0.0.1',
                'HTTP_USER_AGENT' => 'PHPUnit',
            ],
            content: (string) json_encode(['form_contact' => $formData], JSON_THROW_ON_ERROR),
        );
        $request->setSession($session);

        $stack = new RequestStack();
        $stack->push($request);

        return $stack;
    }

    private function makeFormFactory(): FormFactoryInterface
    {
        // For unit tests, we don't need CSRF protection - it causes issues with submit()
        // $csrf = new CsrfTokenManager();
        $validator = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator();

        return Forms::createFormFactoryBuilder()
          // ->addExtension(new CsrfExtension($csrf))  // Disabled for unit tests
            ->addExtension(new ValidatorExtension($validator))
            ->getFormFactory();
    }

    private function makeService(RequestStack $stack): FormContactService
    {
        $forms = $this->makeFormFactory();
        $mailMan = $this->createStub(MailManService::class);
        $em = $this->createStub(EntityManagerInterface::class);
        $challenges = $this->createStub(FormChallengeService::class);

        return new FormContactService($forms, $stack, $mailMan, $em, new NullLogger(), $challenges);
    }

    private function makeServiceWithMocks(
        RequestStack $stack,
        MailManService $mailMan,
    ): FormContactService {
        $forms = $this->makeFormFactory();
        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('persist');
        $em->method('flush');
        // A stubbed verify() returns null: the challenge counts as solved
        $challenges = $this->createStub(FormChallengeService::class);

        return new FormContactService($forms, $stack, $mailMan, $em, new NullLogger(), $challenges);
    }
}

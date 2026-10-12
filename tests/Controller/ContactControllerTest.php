<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\FormContactEntity;
use App\Repository\FormContactRepository;
use App\Service\FormChallengeService;
use App\Tests\DatabaseTestCase;
use App\Tests\FormChallengeSolverTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

class ContactControllerTest extends DatabaseTestCase
{
    use FormChallengeSolverTrait;

    public function testContactPageIsSuccessful(): void
    {
        $client = static::createClient();
        $client->request('GET', '/kontakt');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('.contact-intro__title', 'Wir sind für Sie da');
    }

    public function testFormHasAllRequiredFields(): void
    {
        $client = static::createClient();
        $client->request('GET', '/kontakt');

        $this->assertSelectorExists('input[name="form_contact[name]"]');
        $this->assertSelectorExists('input[name="form_contact[email]"]');
        $this->assertSelectorExists('input[name="form_contact[phone]"]');
        $this->assertSelectorExists('textarea[name="form_contact[message]"]');
        $this->assertSelectorExists('input[name="form_contact[consent]"]');
        $this->assertSelectorExists('input[name="form_contact[copy]"]');
        $this->assertSelectorExists('input[name="form_contact[_token]"]');
    }

    public function testFormCarriesSpamChallenge(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/kontakt');

        $challenge = $crawler->filter('input[type="hidden"][name="form_contact[challenge]"]');
        $solution = $crawler->filter('input[type="hidden"][name="form_contact[solution]"]');

        $this->assertCount(1, $challenge);
        $this->assertMatchesRegularExpression('/^\d+\.[0-9a-f]{24}\.\d+\.[0-9a-f]{64}$/', (string) $challenge->attr('value'));
        $this->assertCount(1, $solution);
        $this->assertNull($solution->attr('value'));
    }

    public function testHoneypotFieldsLookLikeRegularFields(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/kontakt');

        $regularField = $crawler->filter('input[name="form_contact[phone]"]');

        foreach (['emailrep', 'website'] as $name) {
            $field = $crawler->filter(sprintf('input[name="form_contact[%s]"]', $name));

            $this->assertCount(1, $field);
            $this->assertSame('text', $field->attr('type'));
            $this->assertSame($regularField->attr('class'), $field->attr('class'));

            // Nothing in the markup may give the trap away; it is hidden by the stylesheet (.rep) only
            foreach (['style', 'tabindex', 'aria-hidden', 'hidden'] as $attribute) {
                $this->assertNull($field->attr($attribute), sprintf('%s must not carry "%s".', $name, $attribute));
            }

            $row = $field->ancestors()->first();
            $this->assertSame('mb-3 rep', $row->attr('class'));
            $this->assertNull($row->attr('style'));
            $this->assertNull($row->attr('aria-hidden'));
            $this->assertCount(1, $row->filter(sprintf('label[for="form_contact_%s"]', $name)));
        }
    }

    public function testApiSubmitEmptyFormReturnsErrors(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/kontakt');
        $csrfToken = $crawler->filter('input[name="form_contact[_token]"]')->attr('value');

        $this->submitJson($client, ['form_contact' => ['_token' => $csrfToken]]);

        $this->assertResponseStatusCodeSame(422);
        $response = json_decode($client->getResponse()->getContent(), true);

        $this->assertSame('error', $response['status']);
        $this->assertSame('invalid', $response['code']);

        // Check errors presence (simplified checks)
        $this->assertArrayHasKey('name', $response['errors']);
        $this->assertArrayHasKey('email', $response['errors']);
        $this->assertArrayHasKey('message', $response['errors']);
        $this->assertArrayHasKey('consent', $response['errors']);
    }

    public function testApiSubmitWithOnlyNameReturnsOtherErrors(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/kontakt');
        $csrfToken = $crawler->filter('input[name="form_contact[_token]"]')->attr('value');

        $this->submitJson($client, [
            'form_contact' => [
                'name'   => 'John Doe',
                '_token' => $csrfToken,
            ],
        ]);

        $this->assertResponseStatusCodeSame(422);
        $response = json_decode($client->getResponse()->getContent(), true);

        $this->assertArrayNotHasKey('name', $response['errors']);
        $this->assertArrayHasKey('email', $response['errors']);
    }

    public function testApiSubmitValidFormReturnsSuccess(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/kontakt');
        $csrfToken = $crawler->filter('input[name="form_contact[_token]"]')->attr('value');

        $this->submitJson($client, [
            'form_contact' => [
                'name'    => 'John API',
                'email'   => 'api@example.com',
                'message' => 'This is an API test message with sufficient length.',
                'consent' => true,
                'phone'   => '+49 123 456789',
                '_token'  => $csrfToken,
            ] + $this->issueSolvedChallengeFromContainer(),
        ]);

        $this->assertResponseIsSuccessful();
        $response = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('success', $response['status']);
        $this->assertSame('sent', $response['code']);
        // The next message needs a new challenge
        $this->assertMatchesRegularExpression('/^\d+\.[0-9a-f]{24}\.\d+\.[0-9a-f]{64}$/', $response['challenge']);

        $this->assertEmailCount(1);
        $submission = $this->findSubmission('api@example.com');
        $this->assertFalse($submission->isQuarantined());
        $this->assertNull($submission->getQuarantineReason());
    }

    public function testApiHoneypotStrategies(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/kontakt');
        $csrfToken = $crawler->filter('input[name="form_contact[_token]"]')->attr('value');

        // Case 1: Fill website (honeypot)
        $this->submitJson($client, [
            'form_contact' => [
                'name'    => 'Spam',
                'email'   => 'spam@example.com',
                'message' => 'Spam content 12345',
                'consent' => true,
                'website' => 'http://spam.com',
                '_token'  => $csrfToken,
            ] + $this->issueSolvedChallengeFromContainer(),
        ]);

        // Expect fake success, indistinguishable from a delivered message
        $this->assertResponseIsSuccessful();
        $response = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('success', $response['status']);
        $this->assertSame('sent', $response['code']);

        // Stored for review, but not mailed
        $this->assertEmailCount(0);
        $submission = $this->findSubmission('spam@example.com');
        $this->assertTrue($submission->isQuarantined());
        $this->assertSame('honeypot', $submission->getQuarantineReason());
    }

    public function testApiQuarantinesSubmissionWithoutChallenge(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/kontakt');
        $csrfToken = $crawler->filter('input[name="form_contact[_token]"]')->attr('value');

        // A bot posting straight to the API without running the page's JavaScript
        $this->submitJson($client, [
            'form_contact' => [
                'name'    => 'Direct Poster',
                'email'   => 'direct@example.com',
                'message' => 'Posted without the challenge fields.',
                'consent' => true,
                '_token'  => $csrfToken,
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $response = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('sent', $response['code']);

        $this->assertEmailCount(0);
        $submission = $this->findSubmission('direct@example.com');
        $this->assertTrue($submission->isQuarantined());
        $this->assertSame('challenge_missing', $submission->getQuarantineReason());
    }

    public function testApiQuarantinesSubmissionWithUnsolvedChallenge(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/kontakt');
        $csrfToken = $crawler->filter('input[name="form_contact[_token]"]')->attr('value');
        $solved = $this->issueSolvedChallengeFromContainer();

        $this->submitJson($client, [
            'form_contact' => [
                'name'      => 'No Script',
                'email'     => 'noscript@example.com',
                'message'   => 'Sent the challenge back without solving it.',
                'consent'   => true,
                'challenge' => $solved['challenge'],
                'solution'  => '',
                '_token'    => $csrfToken,
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertEmailCount(0);
        $this->assertSame('pow_missing', $this->findSubmission('noscript@example.com')->getQuarantineReason());
    }

    public function testApiQuarantinesSubmissionSentImmediatelyAfterPageLoad(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/kontakt');
        $csrfToken = $crawler->filter('input[name="form_contact[_token]"]')->attr('value');
        // The challenge rendered into the page is brand new: no human fills in the form that fast
        $challenge = (string) $crawler->filter('input[name="form_contact[challenge]"]')->attr('value');

        $this->submitJson($client, [
            'form_contact' => [
                'name'      => 'Fast Bot',
                'email'     => 'fast@example.com',
                'message'   => 'Solved the puzzle but did not wait.',
                'consent'   => true,
                'challenge' => $challenge,
                'solution'  => self::solveChallenge($challenge),
                '_token'    => $csrfToken,
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertEmailCount(0);
        $this->assertSame('too_fast', $this->findSubmission('fast@example.com')->getQuarantineReason());
    }

    public function testApiCollectsAllFailedSpamChecks(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/kontakt');
        $csrfToken = $crawler->filter('input[name="form_contact[_token]"]')->attr('value');

        $this->submitJson($client, [
            'form_contact' => [
                'name'     => 'Greedy Bot',
                'email'    => 'greedy@example.com',
                'message'  => 'Filled in every field it could find.',
                'consent'  => true,
                'emailrep' => 'greedy@example.com',
                '_token'   => $csrfToken,
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertSame(
            'honeypot,challenge_missing',
            $this->findSubmission('greedy@example.com')->getQuarantineReason(),
        );
    }

    public function testApiInvalidCsrfToken(): void
    {
        $client = static::createClient();

        $this->submitJson($client, [
            'form_contact' => [
                'name'    => 'John',
                'message' => 'Test message 123',
                'email'   => 'john@example.com',
                'consent' => true,
                '_token'  => 'invalid_token',
            ],
        ]);

        // CSRF failure usually results in validation error on the token field or form level
        // or a 422 because the form is invalid
        $this->assertResponseStatusCodeSame(422);
    }

    public function testApiRejectsMalformedJson(): void
    {
        $client = static::createClient();

        $client->request(
            'POST',
            '/api/contact',
            [],
            [],
            [
                'CONTENT_TYPE'          => 'application/json',
                'HTTP_ACCEPT'           => 'application/json',
                'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
            ],
            '{invalid-json}',
        );

        $this->assertResponseStatusCodeSame(400);
        $response = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('error', $response['status']);
        $this->assertSame('json', $response['code']);
    }

    /**
     * @return array{challenge: string, solution: string}
     */
    private function issueSolvedChallengeFromContainer(): array
    {
        return self::issueSolvedChallenge(static::getContainer()->get(FormChallengeService::class));
    }

    private function findSubmission(string $emailAddress): FormContactEntity
    {
        $submission = static::getContainer()
            ->get(FormContactRepository::class)
            ->findOneBy(['emailAddress' => $emailAddress]);

        $this->assertInstanceOf(FormContactEntity::class, $submission);

        return $submission;
    }

    private function submitJson(KernelBrowser $client, array $payload): void
    {
        $client->request(
            'POST',
            '/api/contact',
            [],
            [],
            [
                'CONTENT_TYPE'          => 'application/json',
                'HTTP_ACCEPT'           => 'application/json',
                'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
            ],
            (string) json_encode($payload, JSON_THROW_ON_ERROR),
        );
    }
}

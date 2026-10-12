<?php
declare(strict_types=1);

namespace App\Service;

use App\Entity\FormContactEntity;
use App\Entity\FormSubmissionMetaEntity;
use App\Form\FormContactType;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class FormContactService extends AbstractFormService
{
    private const string SESSION_RATE_KEY = 'cf_times';

    private ?FormInterface $form = null;

    public function __construct(
        private readonly FormFactoryInterface $forms,
        private readonly RequestStack $requests,
        private readonly MailManService $mailMan,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger,
        private readonly FormChallengeService $challenges,
    ) {
    }

    public function getForm(): FormInterface
    {
        if (null === $this->form) {
            $this->form = $this->forms->create(FormContactType::class, new FormContactEntity(), [
                'challenge' => $this->challenges->issue(),
            ]);
        }

        return $this->form;
    }

    /**
     * Handle contact form submission via AJAX/API.
     */
    public function handleAjax(): JsonResponse
    {
        try {
            $boot = $this->handleFormRequest($this->requests);
        } catch (\InvalidArgumentException) {
            return new JsonResponse(
                [
                    'status'  => 'error',
                    'code'    => 'json',
                    'message' => 'Die Anfrage enthielt kein gültiges JSON. Bitte laden Sie die Seite neu und versuchen Sie es erneut.',
                ],
                400,
            );
        }

        if (null === $boot) {
            return new JsonResponse(['status' => 'error', 'message' => 'No data submitted'], 400);
        }

        [$request, $form, $session] = $boot;

        // Centralized rate limit
        $rl = $this->rateLimitCheck(
            $session,
            self::SESSION_RATE_KEY,
            self::RATE_MIN_INTERVAL_SECONDS,
            self::RATE_MAX_PER_WINDOW,
            self::RATE_WINDOW_SECONDS,
        );

        if ($rl['blocked']) {
            return new JsonResponse(
                [
                    'status'  => 'error',
                    'code'    => 'rate',
                    'message' => 'Sie sind etwas zu schnell unterwegs. Bitte warten Sie einen Moment und versuchen Sie es dann erneut. Sollte das Problem weiterhin bestehen, kontaktieren Sie uns gerne direkt per E‑Mail.',
                ],
                429,
            );
        }

        // Honeypot check
        $honey = trim($this->getHoneypotValue($form, 'website'));

        /** @var FormContactEntity $contactForm */
        $contactForm = $form->getData();

        $honeypotFilled = '' !== $honey || '' !== trim($contactForm->getEmailrep());

        if ($honeypotFilled && !$form->isValid()) {
            $this->rateLimitTickNow($session, self::SESSION_RATE_KEY);

            // Nothing storable; pretend success
            return $this->sentResponse();
        }

        if (!$form->isValid()) {
            $hasTechnical = false;
            $hasInput = false;
            $errors = $this->getFormErrors($form);

            foreach ($errors as $field => $messages) {
                foreach ($messages as $msg) {
                    if (
                        false !== stripos($msg, 'token') ||
                        false !== stripos($msg, 'technisch') ||
                        false !== stripos($msg, 'CSRF')
                    ) {
                        $hasTechnical = true;
                    } else {
                        $hasInput = true;
                    }
                }
            }

            $message = '';

            if (true === $hasTechnical) {
                $message .=
                  'Leider ist ein technischer Fehler aufgetreten. Bitte laden Sie die Seite neu und versuchen Sie es erneut. Sollte das Problem weiterhin bestehen, schreiben Sie uns gerne direkt eine E‑Mail.';
            }

            if (true === $hasInput) {
                $message .=
                  ('' !== $message ? ' ' : '') .
                  'Bitte geben Sie Ihren Namen, eine gültige E‑Mail-Adresse und eine aussagekräftige Nachricht an, damit wir Ihr Anliegen bestmöglich bearbeiten können.';
            }

            if ('' === $message) {
                $message =
                  'Entschuldigung, es ist ein Fehler aufgetreten. Bitte überprüfen Sie Ihre Eingaben und versuchen Sie es erneut.';
            }

            return new JsonResponse(
                [
                    'status'  => 'error',
                    'code'    => 'invalid',
                    'message' => $message,
                    'errors'  => $errors,
                ],
                422,
            );
        }

        // Spam checks: suspicious submissions are quarantined (stored, not mailed) instead of rejected
        $spamReasons = $honeypotFilled ? ['honeypot'] : [];
        $challengeFailure = $this->challenges->verify(
            (string) $form->get('challenge')->getData(),
            (string) $form->get('solution')->getData(),
        );

        if (null !== $challengeFailure) {
            $spamReasons[] = $challengeFailure;
        }

        if ([] !== $spamReasons) {
            $contactForm->quarantine($spamReasons);
        }

        // Prepare meta-data
        $meta = (new FormSubmissionMetaEntity())
            ->setIp((string) $request->server->get('REMOTE_ADDR', ''))
            ->setUserAgent((string) $request->server->get('HTTP_USER_AGENT', ''))
            ->setTime(date('c'))
            ->setHost($request->getHost());
        $contactForm->setMeta($meta);

        // Database persistence (optional)
        $storedInDatabase = false;

        try {
            $this->em->persist($contactForm);
            $this->em->flush();
            $storedInDatabase = true;
        } catch (\Exception $dbException) {
            $this->logger->error('Contact form database error', ['exception' => $dbException]);
        }

        if ($contactForm->isQuarantined()) {
            $context = ['reasons' => $spamReasons, 'email' => $contactForm->getEmailAddress(), 'ip' => $meta->getIp()];

            if ($storedInDatabase) {
                $this->logger->notice('Contact form submission quarantined', $context);
            } else {
                $this->logger->error('Contact form submission quarantined but not stored', $context);
            }

            $this->rateLimitTickNow($session, self::SESSION_RATE_KEY);

            // Pretend success
            return $this->sentResponse();
        }

        // Send email
        $mailDeliveryFailed = false;

        try {
            $this->mailMan->sendContactForm($contactForm);
        } catch (TransportExceptionInterface $mailException) {
            $this->logger->error('Contact form mail error', ['exception' => $mailException]);
            $mailDeliveryFailed = true;

            if (!$storedInDatabase) {
                return new JsonResponse(
                    [
                        'status'    => 'error',
                        'code'      => 'mail',
                        'message'   => 'Leider konnten wir Ihre Nachricht technisch nicht übermitteln. Bitte versuchen Sie es später erneut oder schreiben Sie uns direkt eine E‑Mail. Wir entschuldigen uns für die Unannehmlichkeiten.',
                        'challenge' => $this->challenges->issue(),
                    ],
                    500,
                );
            }
        }

        // Success
        $this->rateLimitTickNow($session, self::SESSION_RATE_KEY);

        if ($mailDeliveryFailed) {
            return new JsonResponse(
                [
                    'status'    => 'success',
                    'code'      => 'stored',
                    'message'   => 'Vielen Dank für Ihre Nachricht! Ihre Anfrage wurde sicher gespeichert. Die direkte Weiterleitung per E‑Mail war vorübergehend nicht verfügbar, wir kümmern uns aber trotzdem darum. Sollten Sie innerhalb von 48 Stunden keine Rückmeldung erhalten, schreiben Sie uns bitte direkt an post@ft-welt.de.',
                    'challenge' => $this->challenges->issue(),
                ],
            );
        }

        return $this->sentResponse();
    }

    /**
     * The regular "message sent" answer. Quarantined submissions get the very same answer (including
     * a fresh challenge for the next message) so that senders cannot tell they were held back.
     */
    private function sentResponse(): JsonResponse
    {
        return new JsonResponse([
            'status'    => 'success',
            'code'      => 'sent',
            'message'   => 'Vielen Dank für Ihre Nachricht! Wir sind ein Team und melden uns in der Regel innerhalb von 48 Stunden bei Ihnen. Sollten Sie keine Rückmeldung erhalten, schreiben Sie uns bitte erneut – manchmal geht auch digital etwas verloren.',
            'challenge' => $this->challenges->issue(),
        ]);
    }

    private function getFormErrors(FormInterface $form): array
    {
        $errors = [];

        foreach ($form->getErrors() as $error) {
            $errors['global'][] = $error->getMessage();
        }

        foreach ($form->all() as $child) {
            if (!$child->isValid()) {
                foreach ($child->getErrors() as $error) {
                    $errors[$child->getName()][] = $error->getMessage();
                }
            }
        }

        return $errors;
    }
}

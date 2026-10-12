<?php

declare(strict_types=1);

namespace App\Tests\Command;

use App\Entity\FormContactEntity;
use App\Entity\FormSubmissionMetaEntity;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Shared helpers for the contact submission console commands. Expects to be used in a DatabaseTestCase.
 */
trait ContactSubmissionCommandTestTrait
{
    /**
     * @param array<string, string|int> $input
     */
    private function runConsoleCommand(string $name, array $input = []): CommandTester
    {
        // Make sure the kernel is booted (and the schema exists) even when nothing was persisted
        $this->getEntityManager();

        $tester = new CommandTester((new Application(static::$kernel))->find($name));
        $tester->execute($input);

        return $tester;
    }

    /**
     * @param list<string> $quarantineReasons
     */
    private function persistSubmission(string $name, string $email, string $message, array $quarantineReasons = []): int
    {
        $contact = (new FormContactEntity())
            ->setName($name)
            ->setEmailAddress($email)
            ->setPhone('+49 30 1234567')
            ->setMessage($message)
            ->setConsent(true)
            ->setCopy(false)
            ->setMeta((new FormSubmissionMetaEntity())->setIp('203.0.113.7')->setUserAgent('TestAgent/1.0'));

        if ([] !== $quarantineReasons) {
            $contact->quarantine($quarantineReasons);
        }

        $em = $this->getEntityManager();
        $em->persist($contact);
        $em->flush();

        return (int) $contact->getId();
    }
}

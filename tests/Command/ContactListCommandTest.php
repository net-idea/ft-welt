<?php

declare(strict_types=1);

namespace App\Tests\Command;

use App\Tests\DatabaseTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

class ContactListCommandTest extends DatabaseTestCase
{
    use ContactSubmissionCommandTestTrait;

    public function testNoRequestsAreReported(): void
    {
        $this->persistSubmission('Bot', 'bot@example.com', 'Buy cheap links now', ['honeypot']);

        $tester = $this->runContactCommand();

        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
        $this->assertStringContainsString('There are no contact requests yet.', $tester->getDisplay());
    }

    public function testListsDeliveredRequestsOnly(): void
    {
        $this->persistSubmission('Erste Kundin', 'erste@example.com', 'Anfrage zu Fenstern.');
        $this->persistSubmission('Bot', 'bot@example.com', 'Buy cheap links now', ['honeypot']);
        $this->persistSubmission('Zweiter Kunde', 'zweiter@example.com', 'Anfrage zu Haustüren.');

        $display = $this->runContactCommand()->getDisplay();

        $this->assertStringContainsString('erste@example.com', $display);
        $this->assertStringContainsString('Anfrage zu Fenstern.', $display);
        $this->assertStringContainsString('zweiter@example.com', $display);
        $this->assertStringContainsString('+49 30 1234567', $display);
        $this->assertStringNotContainsString('bot@example.com', $display);
        $this->assertStringNotContainsString('Reasons', $display);
        $this->assertStringContainsString('Showing 2 of 2 contact requests.', $display);
        // Newest first
        $this->assertLessThan(strpos($display, 'erste@example.com'), strpos($display, 'zweiter@example.com'));
    }

    public function testLimitRestrictsTheList(): void
    {
        $this->persistSubmission('Erste Kundin', 'erste@example.com', 'Anfrage zu Fenstern.');
        $this->persistSubmission('Zweiter Kunde', 'zweiter@example.com', 'Anfrage zu Haustüren.');

        $display = $this->runContactCommand(['--limit' => 1])->getDisplay();

        $this->assertStringContainsString('zweiter@example.com', $display);
        $this->assertStringNotContainsString('erste@example.com', $display);
        $this->assertStringContainsString('Showing 1 of 2 contact requests.', $display);
    }

    public function testShowsSingleRequestInFull(): void
    {
        $message = str_repeat('Fenster ', 30) . "ENDE\nzweite Zeile";
        $id = $this->persistSubmission('Kundin', 'kundin@example.com', $message);

        $tester = $this->runContactCommand(['id' => (string) $id]);
        $display = $tester->getDisplay();

        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
        $this->assertStringContainsString('kundin@example.com', $display);
        $this->assertStringContainsString('+49 30 1234567', $display);
        $this->assertStringContainsString('203.0.113.7', $display);
        $this->assertStringContainsString("ENDE\nzweite Zeile", $display);
        $this->assertStringNotContainsString('Reasons', $display);
    }

    public function testQuarantinedSubmissionIsNotShownById(): void
    {
        $id = $this->persistSubmission('Bot', 'bot@example.com', 'Buy cheap links now', ['honeypot']);

        $tester = $this->runContactCommand(['id' => (string) $id]);

        $this->assertSame(Command::FAILURE, $tester->getStatusCode());
        $this->assertStringContainsString(sprintf('no contact request with ID %d', $id), $tester->getDisplay());
        $this->assertStringNotContainsString('bot@example.com', $tester->getDisplay());
    }

    /**
     * @param array<string, string|int> $input
     */
    private function runContactCommand(array $input = []): CommandTester
    {
        return $this->runConsoleCommand('app:contact:list', $input);
    }
}

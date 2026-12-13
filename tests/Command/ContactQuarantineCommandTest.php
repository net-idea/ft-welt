<?php

declare(strict_types=1);

namespace App\Tests\Command;

use App\Tests\DatabaseTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

class ContactQuarantineCommandTest extends DatabaseTestCase
{
    use ContactSubmissionCommandTestTrait;

    public function testEmptyQuarantineIsReported(): void
    {
        $this->persistSubmission('Kundin', 'kundin@example.com', 'Eine ganz normale Anfrage.');

        $tester = $this->runContactCommand();

        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
        $this->assertStringContainsString('The quarantine is empty.', $tester->getDisplay());
    }

    public function testListsQuarantinedSubmissionsOnly(): void
    {
        $this->persistSubmission('Kundin', 'kundin@example.com', 'Eine ganz normale Anfrage.');
        $this->persistSubmission('Bot One', 'bot1@example.com', 'Buy cheap links now', ['honeypot', 'pow_missing']);
        $this->persistSubmission('Bot Two', 'bot2@example.com', 'More cheap links', ['too_fast']);

        $display = $this->runContactCommand()->getDisplay();

        $this->assertStringContainsString('bot1@example.com', $display);
        $this->assertStringContainsString('honeypot,pow_missing', $display);
        $this->assertStringContainsString('203.0.113.7', $display);
        $this->assertStringContainsString('bot2@example.com', $display);
        $this->assertStringContainsString('too_fast', $display);
        $this->assertStringNotContainsString('kundin@example.com', $display);
        $this->assertStringContainsString('Showing 2 of 2 quarantined submissions.', $display);
        // Newest first
        $this->assertLessThan(strpos($display, 'bot1@example.com'), strpos($display, 'bot2@example.com'));
    }

    public function testLimitRestrictsTheList(): void
    {
        $this->persistSubmission('Bot One', 'bot1@example.com', 'Buy cheap links now', ['honeypot']);
        $this->persistSubmission('Bot Two', 'bot2@example.com', 'More cheap links', ['too_fast']);

        $display = $this->runContactCommand(['--limit' => 1])->getDisplay();

        $this->assertStringContainsString('bot2@example.com', $display);
        $this->assertStringNotContainsString('bot1@example.com', $display);
        $this->assertStringContainsString('Showing 1 of 2 quarantined submissions.', $display);
    }

    public function testLongMessagesAreShortenedInTheList(): void
    {
        $this->persistSubmission('Bot', 'bot@example.com', str_repeat('spam ', 40) . 'THE-END', ['honeypot']);

        $display = $this->runContactCommand()->getDisplay();

        $this->assertStringContainsString('spam spam spam', $display);
        $this->assertStringNotContainsString('THE-END', $display);
    }

    public function testShowsSingleSubmissionInFull(): void
    {
        $message = str_repeat('spam ', 40) . "THE-END\nsecond line";
        $id = $this->persistSubmission('Bot', 'bot@example.com', $message, ['honeypot']);

        $tester = $this->runContactCommand(['id' => (string) $id]);
        $display = $tester->getDisplay();

        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
        $this->assertStringContainsString('bot@example.com', $display);
        $this->assertStringContainsString('honeypot', $display);
        $this->assertStringContainsString('TestAgent/1.0', $display);
        $this->assertStringContainsString("THE-END\nsecond line", $display);
    }

    public function testRegularSubmissionIsNotShownById(): void
    {
        $id = $this->persistSubmission('Kundin', 'kundin@example.com', 'Eine ganz normale Anfrage.');

        $tester = $this->runContactCommand(['id' => (string) $id]);

        $this->assertSame(Command::FAILURE, $tester->getStatusCode());
        $this->assertStringContainsString(sprintf('no quarantined submission with ID %d', $id), $tester->getDisplay());
        $this->assertStringNotContainsString('kundin@example.com', $tester->getDisplay());
    }

    public function testControlCharactersAndFormattingTagsFromSpamAreNeutralised(): void
    {
        $id = $this->persistSubmission('Bot', 'bot@example.com', "evil \e[2J<error>tag</error> text", ['honeypot']);

        $display = $this->runContactCommand(['id' => (string) $id])->getDisplay();

        $this->assertStringNotContainsString("\e", $display);
        $this->assertStringContainsString('evil [2J<error>tag</error> text', $display);
    }

    /**
     * @param array<string, string|int> $input
     */
    private function runContactCommand(array $input = []): CommandTester
    {
        return $this->runConsoleCommand('app:contact:quarantine', $input);
    }
}

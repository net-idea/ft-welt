<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\FormContactEntity;
use App\Repository\FormContactRepository;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Read-only view on stored contact form submissions: a list (newest first) or a single one in full.
 * Child commands decide whether they cover the delivered submissions or the spam quarantine.
 */
abstract class AbstractContactSubmissionsCommand
{
    private const int EXCERPT_LENGTH = 60;

    public function __construct(
        private readonly FormContactRepository $contacts,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'ID of a submission to show in full')]
        ?int $id = null,
        #[Option(description: 'Maximum number of submissions to list (newest first)')]
        int $limit = 50,
    ): int {
        if (null !== $id) {
            return $this->showSubmission($io, $id);
        }

        $quarantined = $this->coversQuarantine();
        $total = $this->contacts->count(['quarantined' => $quarantined]);

        if (0 === $total) {
            $io->success($quarantined ? 'The quarantine is empty.' : 'There are no contact requests yet.');

            return Command::SUCCESS;
        }

        $submissions = $this->contacts->findBy(['quarantined' => $quarantined], ['id' => 'DESC'], max(1, $limit));

        $io->table(
            $quarantined
                ? ['ID', 'Received', 'Reasons', 'Name', 'E-mail', 'IP', 'Message']
                : ['ID', 'Received', 'Name', 'E-mail', 'Phone', 'Message'],
            array_map(
                fn (FormContactEntity $contact): array => $quarantined
                    ? [
                        $contact->getId(),
                        $contact->getCreatedAt()->format('Y-m-d H:i'),
                        $this->clean((string) $contact->getQuarantineReason()),
                        $this->excerpt($contact->getName()),
                        $this->excerpt($contact->getEmailAddress()),
                        $this->clean((string) $contact->getMeta()->getIp()),
                        $this->excerpt($contact->getMessage()),
                    ]
                    : [
                        $contact->getId(),
                        $contact->getCreatedAt()->format('Y-m-d H:i'),
                        $this->excerpt($contact->getName()),
                        $this->excerpt($contact->getEmailAddress()),
                        $this->clean($contact->getPhone()),
                        $this->excerpt($contact->getMessage()),
                    ],
                $submissions,
            ),
        );
        $io->writeln(sprintf(
            'Showing %d of %d %s. Pass an ID to read one in full.',
            count($submissions),
            $total,
            $quarantined ? 'quarantined submissions' : 'contact requests',
        ));

        return Command::SUCCESS;
    }

    /**
     * True for the spam quarantine, false for the submissions that were delivered by mail.
     */
    abstract protected function coversQuarantine(): bool;

    private function showSubmission(SymfonyStyle $io, int $id): int
    {
        $quarantined = $this->coversQuarantine();
        $contact = $this->contacts->findOneBy(['id' => $id, 'quarantined' => $quarantined]);

        if (null === $contact) {
            $io->error(sprintf(
                'There is no %s with ID %d.',
                $quarantined ? 'quarantined submission' : 'contact request',
                $id,
            ));

            return Command::FAILURE;
        }

        $meta = $contact->getMeta();

        $details = [
            ['ID' => $contact->getId()],
            ['Received' => $contact->getCreatedAt()->format('Y-m-d H:i:s')],
        ];

        if ($quarantined) {
            $details[] = ['Reasons' => $this->clean((string) $contact->getQuarantineReason())];
        }

        $io->definitionList(
            ...$details,
            ...[
                ['Name' => $this->clean($contact->getName())],
                ['E-mail'         => $this->clean($contact->getEmailAddress())],
                ['Phone'          => $this->clean($contact->getPhone())],
                ['Copy requested' => $contact->getCopy() ? 'yes' : 'no'],
                ['IP'             => $this->clean((string) $meta->getIp())],
                ['User agent'     => $this->clean((string) $meta->getUserAgent())],
            ],
        );
        $io->section('Message');
        $io->writeln($this->clean($contact->getMessage(), keepLineBreaks: true));

        return Command::SUCCESS;
    }

    private function excerpt(string $text): string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));

        if (mb_strlen($text) > self::EXCERPT_LENGTH) {
            $text = mb_substr($text, 0, self::EXCERPT_LENGTH - 1) . '…';
        }

        return $this->clean($text);
    }

    /**
     * Submissions are untrusted input: keep control characters and console formatting tags out of the terminal.
     */
    private function clean(string $text, bool $keepLineBreaks = false): string
    {
        $pattern = $keepLineBreaks ? '/[^\P{C}\n]/u' : '/\p{C}/u';

        return OutputFormatter::escape((string) preg_replace($pattern, '', $text));
    }
}

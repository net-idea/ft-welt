<?php

declare(strict_types=1);

namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(
    name: 'app:contact:quarantine',
    description: 'Lists contact form submissions that were held back as suspected spam',
)]
class ContactQuarantineCommand extends AbstractContactSubmissionsCommand
{
    protected function coversQuarantine(): bool
    {
        return true;
    }
}

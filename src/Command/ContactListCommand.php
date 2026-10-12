<?php

declare(strict_types=1);

namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(
    name: 'app:contact:list',
    description: 'Lists contact form submissions that were delivered (everything outside the spam quarantine)',
)]
class ContactListCommand extends AbstractContactSubmissionsCommand
{
    protected function coversQuarantine(): bool
    {
        return false;
    }
}

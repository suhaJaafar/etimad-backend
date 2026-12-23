<?php

namespace App\Console\Commands;

use App\Domain\Documents\Actions\ExpireDocuments as ExpirePassedDocuments;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('documents:expire')]
#[Description('Mark the verified documents whose expiry date has passed as expired, and tell their applicants')]
class ExpireDocuments extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(ExpirePassedDocuments $expireDocuments): int
    {
        $count = $expireDocuments->handle();

        $this->info("{$count} document(s) expired.");

        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use App\Http\Modules\Documents\Actions\ExpireDocumentsAction;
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
    public function handle(ExpireDocumentsAction $expireDocuments): int
    {
        $count = $expireDocuments->execute();

        $this->info("{$count} document(s) expired.");

        return self::SUCCESS;
    }
}

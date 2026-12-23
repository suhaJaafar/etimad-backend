<?php

namespace App\Domain\DocumentTypes\Actions;

use App\Domain\Applications\Actions\RefreshApplicationStatus;
use App\Enums\ApplicantType;
use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\DocumentType;
use App\Notifications\DocumentRequired;
use Illuminate\Database\Eloquent\Collection;

class SyncApplicationsWithDocumentType
{
    public function __construct(private RefreshApplicationStatus $refreshStatus) {}

    /**
     * After the catalogue changed, work out again the status of every submitted application whose requirements changed,
     * and ask the ones that don't hold a document that just became required for it. Drafts follow when submitted.
     *
     * @param  list<ApplicantType>  $requiredBefore  the applicant types the document type was required for before the change
     */
    public function handle(DocumentType $documentType, array $requiredBefore): void
    {
        $before = array_map(fn (ApplicantType $type) => $type->value, $requiredBefore);
        $after = array_map(fn (ApplicantType $type) => $type->value, $documentType->exists ? $documentType->requiredFor() : []);
        $newlyRequired = array_values(array_diff($after, $before));
        $changed = array_values(array_unique([...$newlyRequired, ...array_diff($before, $after)]));

        if ($changed === []) {
            return;
        }

        $catalog = DocumentType::query()->ordered()->get();

        Application::query()
            ->whereIn('type', $changed)
            ->whereIn('status', array_filter(ApplicationStatus::cases(), fn (ApplicationStatus $status) => $status->followsDocuments()))
            ->with('user')
            ->chunkById(100, function (Collection $applications) use ($catalog, $documentType, $newlyRequired): void {
                foreach ($applications as $application) {
                    $this->refreshStatus->handle($application, $catalog);

                    if (in_array($application->type->value, $newlyRequired, true) && ! $application->documents->contains('document_type_id', $documentType->id)) {
                        $application->user?->notify(new DocumentRequired($application, $documentType));
                    }
                }
            });
    }
}

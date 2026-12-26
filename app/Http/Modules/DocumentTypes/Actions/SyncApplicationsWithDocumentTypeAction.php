<?php

namespace App\Http\Modules\DocumentTypes\Actions;

use App\ApplicantTypeEnum;
use App\ApplicationStatusEnum;
use App\Http\Modules\Applications\Actions\RefreshApplicationStatusAction;
use App\Models\Application;
use App\Models\DocumentType;
use App\Notifications\DocumentRequired;
use Illuminate\Database\Eloquent\Collection;

class SyncApplicationsWithDocumentTypeAction
{
    public function __construct(private RefreshApplicationStatusAction $refreshStatus) {}

    /**
     * After the catalogue changed, work out again the status of every submitted application whose requirements changed,
     * and ask the ones that don't hold a document that just became required for it. Drafts follow when submitted.
     *
     * @param  list<ApplicantTypeEnum>  $requiredBefore  the applicant types the document type was required for before the change
     */
    public function execute(DocumentType $documentType, array $requiredBefore): void
    {
        $before = array_map(fn (ApplicantTypeEnum $type) => $type->value, $requiredBefore);
        $after = array_map(fn (ApplicantTypeEnum $type) => $type->value, $documentType->exists ? $documentType->requiredFor() : []);
        $newlyRequired = array_values(array_diff($after, $before));
        $changed = array_values(array_unique([...$newlyRequired, ...array_diff($before, $after)]));

        if ($changed === []) {
            return;
        }

        $catalog = DocumentType::query()->ordered()->get();

        Application::query()
            ->whereIn('type', $changed)
            ->whereIn('status', array_filter(ApplicationStatusEnum::cases(), fn (ApplicationStatusEnum $status) => $status->followsDocuments()))
            ->with('user')
            ->chunkById(100, function (Collection $applications) use ($catalog, $documentType, $newlyRequired): void {
                foreach ($applications as $application) {
                    $this->refreshStatus->execute($application, $catalog);

                    if (in_array((int) $application->type, $newlyRequired, true) && ! $application->documents->contains('document_type_id', $documentType->id)) {
                        $application->user?->notify(new DocumentRequired($application, $documentType));
                    }
                }
            });
    }
}

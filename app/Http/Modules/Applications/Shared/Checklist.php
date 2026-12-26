<?php

namespace App\Http\Modules\Applications\Shared;

use App\ApplicationStatusEnum;
use App\Models\Application;
use App\Models\DocumentType;
use Illuminate\Support\Collection;

/**
 * What an application must hold: a line per document its type is asked for, plus any other document it holds (one
 * whose type was deactivated, or a leftover from before the application changed type), in the catalogue's order.
 * The single place that decides what is missing and, from that, which status the documents give the application.
 */
final readonly class Checklist
{
    /**
     * @param  Collection<int, ChecklistItem>  $items
     */
    private function __construct(private Collection $items) {}

    /**
     * The checklist of the application. Needs its documents loaded.
     *
     * @param  Collection<int, DocumentType>  $documentTypes  every document type, in display order
     */
    public static function for(Application $application, Collection $documentTypes): self
    {
        $documents = $application->documents->keyBy('document_type_id');

        return new self($documentTypes
            ->filter(fn (DocumentType $type) => $type->isAskedOf($application->type) || $documents->has($type->id))
            ->map(fn (DocumentType $type) => new ChecklistItem($type, $type->isRequiredFor($application->type), $documents->get($type->id)))
            ->values());
    }

    /**
     * @return Collection<int, ChecklistItem>
     */
    public function items(): Collection
    {
        return $this->items;
    }

    /**
     * The required documents not uploaded yet, rejected or expired: what the applicant still has to bring.
     *
     * @return Collection<int, DocumentType>
     */
    public function missing(): Collection
    {
        return $this->items->filter(fn (ChecklistItem $item) => $item->isMissing())->map(fn (ChecklistItem $item) => $item->documentType)->values();
    }

    /**
     * Incomplete while a required document is missing; under review while one waits for the staff; complete otherwise.
     * Optional documents never hold an application back.
     */
    public function status(): ApplicationStatusEnum
    {
        if ($this->items->contains(fn (ChecklistItem $item) => $item->isMissing())) {
            return ApplicationStatusEnum::Incomplete;
        }

        if ($this->items->contains(fn (ChecklistItem $item) => $item->isRequired && $item->isAwaitingReview())) {
            return ApplicationStatusEnum::UnderReview;
        }

        return ApplicationStatusEnum::Complete;
    }

    /**
     * Whether every required document is verified and current, which the inspection and the decision rely on.
     */
    public function isComplete(): bool
    {
        return $this->status() === ApplicationStatusEnum::Complete;
    }
}

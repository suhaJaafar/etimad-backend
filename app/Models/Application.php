<?php

namespace App\Models;

use App\ApplicationStatusEnum;
use App\DocumentStatusEnum;
use App\Http\Modules\Applications\Shared\Checklist;
use App\LateReasonEnum;
use App\Models\Concerns\Auditable;
use App\ProblemEnum;
use App\Support\ArabicText;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * A company or an office applying to join the delivery network, with the documents it must bring. The applicant follows
 * it online from their account; one the staff recorded in person or from a paper file may have no account.
 * type, source and status hold the values of ApplicantTypeEnum, ApplicationSourceEnum and ApplicationStatusEnum.
 */
#[Fillable(['user_id', 'type', 'source', 'status', 'name', 'owner_name', 'phone', 'governorate_id', 'address', 'landmark', 'latitude', 'longitude', 'notes', 'created_by_admin_id', 'submitted_at', 'decided_by_admin_id', 'decided_at', 'decision_note'])]
class Application extends Model
{
    use Auditable, HasFactory;

    /**
     * The document catalogue the checklist is built from, given once for a whole list instead of read per application.
     */
    private ?Collection $catalog = null;

    /**
     * Setting a different status also records when, so the stats can tell how long an application has waited in it
     * (without model events, so seeding keeps it too).
     */
    protected function status(): Attribute
    {
        return Attribute::set(function ($value, array $attributes) {
            $status = $value instanceof ApplicationStatusEnum ? $value->value : (int) $value;
            $changed = ! isset($attributes['status']) || (int) $attributes['status'] !== $status;

            return ['status' => $status] + ($changed ? ['status_changed_at' => $this->freshTimestampString()] : []);
        });
    }

    /**
     * Setting the name also sets the search key, the name and owner in a spelling-proof form.
     */
    protected function name(): Attribute
    {
        return Attribute::set(fn (string $value, array $attributes) => ['name' => $value, 'search_key' => self::searchKey($value, $attributes['owner_name'] ?? '')]);
    }

    protected function ownerName(): Attribute
    {
        return Attribute::set(fn (string $value, array $attributes) => ['owner_name' => $value, 'search_key' => self::searchKey($attributes['name'] ?? '', $value)]);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function governorate()
    {
        return $this->belongsTo(Governorate::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(Admin::class, 'created_by_admin_id');
    }

    public function documents()
    {
        return $this->hasMany(ApplicationDocument::class);
    }

    public function inspection()
    {
        return $this->hasOne(Inspection::class);
    }

    public function decidedBy()
    {
        return $this->belongsTo(Admin::class, 'decided_by_admin_id');
    }

    /**
     * Why the application is late, if it is. Needs its documents and inspection loaded.
     */
    public function lateReasons()
    {
        return array_values(array_filter(LateReasonEnum::cases(), fn (LateReasonEnum $reason) => $reason->appliesTo($this)));
    }

    /**
     * What is wrong with the application, if anything. Needs its documents and inspection loaded.
     */
    public function problems()
    {
        return array_values(array_filter(ProblemEnum::cases(), fn (ProblemEnum $problem) => $problem->appliesTo($this)));
    }

    /**
     * Build the checklists of many applications from one read of the catalogue.
     */
    public function withCatalog(Collection $documentTypes)
    {
        $this->catalog = $documentTypes;

        return $this;
    }

    /**
     * What the application must hold and what it is missing. Needs the documents loaded.
     */
    public function checklist()
    {
        return Checklist::for($this, $this->catalog ??= DocumentType::query()->ordered()->get());
    }

    public function scopeStatus($query, $status = null)
    {
        if ($status === null || $status === '') {
            return $query;
        }

        return $query->where('status', $status instanceof ApplicationStatusEnum ? $status->value : (int) $status);
    }

    public function scopeType($query, $type = null)
    {
        if (! $type) {
            return $query;
        }

        return $query->where('type', (int) (is_object($type) ? $type->value : $type));
    }

    public function scopeSource($query, $source = null)
    {
        if (! $source) {
            return $query;
        }

        return $query->where('source', (int) (is_object($source) ? $source->value : $source));
    }

    public function scopeGovernorateId($query, $governorateId = null)
    {
        if (! $governorateId) {
            return $query;
        }

        return $query->where('governorate_id', $governorateId);
    }

    public function scopeUserId($query, $userId = null)
    {
        if (! $userId) {
            return $query;
        }

        return $query->where('user_id', $userId);
    }

    /**
     * The submitted, open applications with a document waiting for the staff.
     */
    public function scopeNeedsReview($query, $needsReview = null)
    {
        if (! filter_var($needsReview, FILTER_VALIDATE_BOOLEAN)) {
            return $query;
        }

        return $query->whereNotIn('status', [ApplicationStatusEnum::Draft->value, ApplicationStatusEnum::Rejected->value])
            ->whereHas('documents', fn ($documents) => $documents->where('status', DocumentStatusEnum::Pending->value));
    }

    /**
     * The late applications: for one reason (an enum or its value), or any ("any", null).
     */
    public function scopeLate($query, $reason = null)
    {
        $reason = $reason instanceof LateReasonEnum ? $reason : LateReasonEnum::tryFrom((string) $reason);
        $reasons = $reason ? [$reason] : LateReasonEnum::cases();

        return $query->where(fn ($match) => array_map(fn (LateReasonEnum $reason) => $match->orWhere(fn ($late) => $reason->scope($late)), $reasons));
    }

    /**
     * The applications with a problem: one in particular (an enum or its value), or any ("any", null).
     */
    public function scopeWithProblem($query, $problem = null)
    {
        $problem = $problem instanceof ProblemEnum ? $problem : ProblemEnum::tryFrom((string) $problem);
        $problems = $problem ? [$problem] : ProblemEnum::cases();

        return $query->where(fn ($match) => array_map(fn (ProblemEnum $problem) => $match->orWhere(fn ($wrong) => $problem->scope($wrong)), $problems));
    }

    /**
     * The submitted, open applications asked for this document that don't hold a current one: not uploaded, rejected or expired.
     */
    public function scopeMissingDocument($query, DocumentType $documentType)
    {
        return $query->whereNotIn('status', [ApplicationStatusEnum::Draft->value, ApplicationStatusEnum::Rejected->value])
            ->when($documentType->applies_to, fn ($query, $type) => $query->where('type', (int) $type))
            ->whereDoesntHave('documents', fn ($documents) => $documents
                ->where('document_type_id', $documentType->id)
                ->whereIn('status', [DocumentStatusEnum::Pending->value, DocumentStatusEnum::Verified->value]));
    }

    public function scopeSubmittedFrom($query, $from = null)
    {
        if (! $from) {
            return $query;
        }

        return $query->whereDate('submitted_at', '>=', $from);
    }

    public function scopeSubmittedTo($query, $to = null)
    {
        if (! $to) {
            return $query;
        }

        return $query->whereDate('submitted_at', '<=', $to);
    }

    /**
     * The applications whose name or owner, in any spelling, phone or number matches the search text.
     */
    public function scopeSearch($query, $search = null)
    {
        $search = trim((string) $search);

        if ($search === '') {
            return $query;
        }

        $key = ArabicText::normalize($search);
        $typedDigits = (string) preg_replace('/\D/', '', $search);
        // Phones are stored as +9647..., so "0772" or "772" should both find +9647722222222. Fewer digits than that are an application number.
        $digits = strlen($typedDigits) >= 4 ? ltrim($typedDigits, '0') : '';

        return $query->where(fn ($match) => $match
            ->when($key !== '', fn ($match) => $match->whereLike('search_key', "%{$key}%"))
            ->when($digits !== '', fn ($match) => $match->orWhereLike('phone', "%{$digits}%"))
            ->when(ctype_digit($search) && strlen($search) <= 9, fn ($match) => $match->orWhereKey((int) $search)));
    }

    private static function searchKey(string $name, string $ownerName)
    {
        return ArabicText::normalize("{$name} {$ownerName}");
    }
}

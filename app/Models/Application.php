<?php

namespace App\Models;

use App\Domain\Applications\Checklist;
use App\Enums\ApplicantType;
use App\Enums\ApplicationSource;
use App\Enums\ApplicationStatus;
use App\Enums\DocumentStatus;
use App\Models\Concerns\Auditable;
use App\Support\ArabicText;
use Database\Factories\ApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * A company or an office applying to join the delivery network, with the documents it must bring. The applicant follows
 * it online from their account; one the staff recorded in person or from a paper file may have no account.
 */
#[Fillable(['user_id', 'type', 'source', 'status', 'name', 'owner_name', 'phone', 'governorate_id', 'address', 'landmark', 'latitude', 'longitude', 'notes', 'created_by_admin_id', 'submitted_at'])]
class Application extends Model
{
    /** @use HasFactory<ApplicationFactory> */
    use Auditable, HasFactory;

    /**
     * The document catalogue the checklist is built from, given once for a whole list instead of read per application.
     *
     * @var Collection<int, DocumentType>|null
     */
    private ?Collection $catalog = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ApplicantType::class,
            'source' => ApplicationSource::class,
            'status' => ApplicationStatus::class,
            'latitude' => 'float',
            'longitude' => 'float',
            'submitted_at' => 'datetime',
        ];
    }

    /**
     * Setting the name also sets the search key, the name and owner in a spelling-proof form (without model events,
     * so seeding keeps it too).
     */
    protected function name(): Attribute
    {
        return Attribute::set(fn (string $value, array $attributes) => ['name' => $value, 'search_key' => self::searchKey($value, $attributes['owner_name'] ?? '')]);
    }

    /**
     * Setting the owner also sets the search key.
     */
    protected function ownerName(): Attribute
    {
        return Attribute::set(fn (string $value, array $attributes) => ['owner_name' => $value, 'search_key' => self::searchKey($attributes['name'] ?? '', $value)]);
    }

    /**
     * The applicant account that follows the application online.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Governorate, $this>
     */
    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    /**
     * The staff member who recorded it, when it didn't come from the portal.
     *
     * @return BelongsTo<Admin, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by_admin_id');
    }

    /**
     * @return HasMany<ApplicationDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(ApplicationDocument::class);
    }

    /**
     * Build the checklists of many applications from one read of the catalogue.
     *
     * @param  Collection<int, DocumentType>  $documentTypes  every document type, in display order
     */
    public function withCatalog(Collection $documentTypes): static
    {
        $this->catalog = $documentTypes;

        return $this;
    }

    /**
     * What the application must hold and what it is missing. Needs the documents loaded.
     */
    public function checklist(): Checklist
    {
        return Checklist::for($this, $this->catalog ??= DocumentType::query()->ordered()->get());
    }

    /**
     * Limit the query to the submitted applications with a document waiting for the staff.
     */
    #[Scope]
    protected function needsReview(Builder $query): void
    {
        $query->where('status', '!=', ApplicationStatus::Draft)
            ->whereHas('documents', fn (Builder $documents) => $documents->where('status', DocumentStatus::Pending));
    }

    /**
     * Limit the query to the applications whose name or owner, in any spelling, phone or number matches the search text.
     */
    #[Scope]
    protected function search(Builder $query, ?string $search): void
    {
        $search = trim((string) $search);

        if ($search === '') {
            return;
        }

        $key = ArabicText::normalize($search);
        $typedDigits = (string) preg_replace('/\D/', '', $search);
        // Phones are stored as +9647..., so "0772" or "772" should both find +9647722222222. Fewer digits than that are an application number.
        $digits = strlen($typedDigits) >= 4 ? ltrim($typedDigits, '0') : '';

        $query->where(fn (Builder $match) => $match
            ->when($key !== '', fn (Builder $match) => $match->whereLike('search_key', "%{$key}%"))
            ->when($digits !== '', fn (Builder $match) => $match->orWhereLike('phone', "%{$digits}%"))
            ->when(ctype_digit($search) && strlen($search) <= 9, fn (Builder $match) => $match->orWhereKey((int) $search)));
    }

    /**
     * Apply the list filters: type, source, governorate, review queue, submission dates and search.
     *
     * @param  array<string, mixed>  $filters
     */
    #[Scope]
    protected function filter(Builder $query, array $filters): void
    {
        $query
            ->when($filters['type'] ?? null, fn (Builder $query, $type) => $query->where('type', $type))
            ->when($filters['source'] ?? null, fn (Builder $query, $source) => $query->where('source', $source))
            ->when($filters['governorate_id'] ?? null, fn (Builder $query, $governorateId) => $query->where('governorate_id', $governorateId))
            ->when($filters['needs_review'] ?? false, fn (Builder $query) => $query->needsReview())
            ->when($filters['from'] ?? null, fn (Builder $query, $from) => $query->whereDate('submitted_at', '>=', $from))
            ->when($filters['to'] ?? null, fn (Builder $query, $to) => $query->whereDate('submitted_at', '<=', $to))
            ->search($filters['search'] ?? null);
    }

    private static function searchKey(string $name, string $ownerName): string
    {
        return ArabicText::normalize("{$name} {$ownerName}");
    }

    /**
     * How many applications of the query are in each status, with zeros for the empty ones.
     *
     * @return Collection<int, int>
     */
    public static function countByStatus(Builder $query): Collection
    {
        $counted = $query->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return collect(ApplicationStatus::cases())->mapWithKeys(fn (ApplicationStatus $status) => [$status->value => (int) ($counted[$status->value] ?? 0)]);
    }
}

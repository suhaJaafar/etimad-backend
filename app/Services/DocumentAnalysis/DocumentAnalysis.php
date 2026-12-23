<?php

namespace App\Services\DocumentAnalysis;

use Carbon\CarbonImmutable;
use Throwable;

/**
 * What a model read from a document's files: whether it can be read and is the requested document, its expiry date,
 * the names on it and its other fields. Stored with the document as an array.
 */
final readonly class DocumentAnalysis
{
    /**
     * @param  list<string>  $personNames
     * @param  list<string>  $organizationNames
     * @param  list<array{label: string, value: string}>  $fields
     */
    public function __construct(
        public bool $isReadable,
        public bool $isRequestedDocument,
        public ?string $documentKind = null,
        public ?string $expiresOn = null,
        public array $personNames = [],
        public array $organizationNames = [],
        public array $fields = [],
        public float $confidence = 0.0,
        public ?string $note = null,
        public string $model = '',
    ) {}

    /**
     * Read a model's answer in the shape of AnalysisPrompt::SCHEMA, keeping only what is well formed.
     *
     * @param  array<string, mixed>  $answer
     */
    public static function fromAnswer(array $answer, string $model): self
    {
        $strings = fn (mixed $list): array => array_values(array_filter(array_map(
            fn (mixed $item) => is_string($item) ? trim($item) : '',
            is_array($list) ? $list : [],
        ), fn (string $item) => $item !== ''));

        $fields = [];

        foreach (is_array($answer['fields'] ?? null) ? $answer['fields'] : [] as $field) {
            if (is_array($field) && is_scalar($field['label'] ?? null) && is_scalar($field['value'] ?? null) && trim((string) $field['value']) !== '') {
                $fields[] = ['label' => trim((string) $field['label']), 'value' => trim((string) $field['value'])];
            }
        }

        return new self(
            isReadable: (bool) ($answer['is_readable'] ?? false),
            isRequestedDocument: (bool) ($answer['is_requested_document'] ?? false),
            documentKind: self::text($answer['document_kind'] ?? null),
            expiresOn: self::date($answer['expiry_date'] ?? null),
            personNames: $strings($answer['person_names'] ?? []),
            organizationNames: $strings($answer['organization_names'] ?? []),
            fields: $fields,
            confidence: max(0.0, min(1.0, is_numeric($answer['confidence'] ?? null) ? (float) $answer['confidence'] : 0.0)),
            note: self::text($answer['note'] ?? null),
            model: $model,
        );
    }

    /**
     * @param  array<string, mixed>  $stored
     */
    public static function fromArray(array $stored): self
    {
        return new self(
            isReadable: $stored['is_readable'],
            isRequestedDocument: $stored['is_requested_document'],
            documentKind: $stored['document_kind'] ?? null,
            expiresOn: $stored['expires_on'] ?? null,
            personNames: $stored['person_names'] ?? [],
            organizationNames: $stored['organization_names'] ?? [],
            fields: $stored['fields'] ?? [],
            confidence: (float) ($stored['confidence'] ?? 0),
            note: $stored['note'] ?? null,
            model: $stored['model'] ?? '',
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'is_readable' => $this->isReadable,
            'is_requested_document' => $this->isRequestedDocument,
            'document_kind' => $this->documentKind,
            'expires_on' => $this->expiresOn,
            'person_names' => $this->personNames,
            'organization_names' => $this->organizationNames,
            'fields' => $this->fields,
            'confidence' => $this->confidence,
            'note' => $this->note,
            'model' => $this->model,
        ];
    }

    /**
     * Every name the model read: the people's and the organisations'.
     *
     * @return list<string>
     */
    public function names(): array
    {
        return [...$this->personNames, ...$this->organizationNames];
    }

    private static function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    /**
     * A real calendar date as Y-m-d, or null for anything else the model wrote.
     */
    private static function date(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);
        } catch (Throwable) {
            return null;
        }

        return $date && $date->format('Y-m-d') === $value ? $value : null;
    }
}

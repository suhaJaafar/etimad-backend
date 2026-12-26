<?php

namespace App\Services\DocumentAnalysis;

use App\ApplicantTypeEnum;
use App\Models\ApplicationDocument;

/**
 * What every model is asked, whichever provider runs it: the instructions, the question about one document, and the
 * JSON schema of the answer (DocumentAnalysis::fromAnswer reads it).
 */
final class AnalysisPrompt
{
    public const INSTRUCTIONS = <<<'TEXT'
        You check scans and phone photos of official Iraqi documents that delivery companies and offices submit to join a delivery network.
        Answer only with JSON that matches the schema.
        - is_readable: false when the main text can't be read: blurred, too dark, cut off, glare, or too small.
        - is_requested_document: whether it is the kind of document requested (a lease contract, an ID card, a licence...). Judge the kind only: whether it is complete, stamped, signed or still valid is for the officer, not you. False only for another kind of paper, a random photo, or a blank page.
        - document_kind: the kind of document you see, in your own words.
        - expiry_date: the date the document expires, is valid until, or its term ends (the end date of a contract), as YYYY-MM-DD in the Gregorian calendar. Dates are often written day-month-year (31-05-2027 or 31/5/2027): convert them. null when it shows none.
        - person_names and organization_names: the names written on it, copied exactly, in Arabic script when written in Arabic.
        - fields: the other useful data on it (document number, issue date, issuing authority, address...), each with a short label.
        - confidence: from 0 to 1, how sure you are of is_readable and is_requested_document.
        - note: one short sentence in Arabic for the officer who reviews it, saying what is wrong or what to check.
        Never guess text you can't read.
        TEXT;

    /**
     * The JSON schema of the answer.
     *
     * @var array<string, mixed>
     */
    public const SCHEMA = [
        'type' => 'object',
        'properties' => [
            'is_readable' => ['type' => 'boolean'],
            'is_requested_document' => ['type' => 'boolean'],
            'document_kind' => ['type' => 'string'],
            'expiry_date' => ['type' => ['string', 'null']],
            'person_names' => ['type' => 'array', 'items' => ['type' => 'string']],
            'organization_names' => ['type' => 'array', 'items' => ['type' => 'string']],
            'fields' => ['type' => 'array', 'items' => [
                'type' => 'object',
                'properties' => ['label' => ['type' => 'string'], 'value' => ['type' => 'string']],
                'required' => ['label', 'value'],
            ]],
            'confidence' => ['type' => 'number'],
            'note' => ['type' => 'string'],
        ],
        'required' => ['is_readable', 'is_requested_document', 'document_kind', 'expiry_date', 'person_names', 'organization_names', 'fields', 'confidence', 'note'],
    ];

    /**
     * The question about this document: what was asked for, and how many images it is.
     */
    public static function question(ApplicationDocument $document, int $images): string
    {
        $type = $document->documentType;
        $applicant = (int) $document->application->type === ApplicantTypeEnum::Office->value ? 'an office' : 'a company';

        return implode("\n", array_filter([
            "Requested document: {$type->name}.",
            $type->description ? "What it should be: {$type->description}" : null,
            "Submitted by {$applicant}.",
            $type->has_expiry ? 'This document expires: read its expiry date.' : 'This document has no expiry date.',
            $images > 1 ? "The {$images} images are its pages or sides, in order." : 'The image is the whole document.',
        ]));
    }
}

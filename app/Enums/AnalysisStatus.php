<?php

namespace App\Enums;

/**
 * Where the automatic check of a document's files stands. It runs in the background after every upload; failed means
 * the files couldn't be checked, and the staff review the document as they would anyway.
 */
enum AnalysisStatus: int
{
    case Pending = 1;
    case Done = 2;
    case Failed = 3;
}

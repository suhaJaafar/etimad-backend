<?php

namespace App\Services\DocumentAnalysis;

use RuntimeException;

/**
 * The files of a document can't be checked, such as a format the model can't read, or an answer that isn't the JSON
 * asked for. Retrying wouldn't help, so the check is marked failed at once.
 */
class DocumentAnalysisFailed extends RuntimeException {}

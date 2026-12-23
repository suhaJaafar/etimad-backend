<?php

namespace App\Enums;

/**
 * Who applies to join the delivery network: a company or an office. Each is asked for its own documents.
 */
enum ApplicantType: int
{
    case Company = 1;
    case Office = 2;
}

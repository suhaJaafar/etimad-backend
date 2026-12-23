<?php

namespace App\Enums;

/**
 * How an application reached the system: the applicant applied online, or the staff recorded it with the applicant
 * in front of them or from an old paper file.
 */
enum ApplicationSource: int
{
    case Portal = 1;
    case WalkIn = 2;
    case PaperFile = 3;
}

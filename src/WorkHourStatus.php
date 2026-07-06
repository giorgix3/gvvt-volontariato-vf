<?php

declare(strict_types=1);

namespace Gvvt\Volontariato;

enum WorkHourStatus: int
{
    case Pending  = 1;   // Nicht bewertet – not yet reviewed
    case Accepted = 2;   // akzeptiert – accepted
    case Rejected = 3;   // abgelehnt – rejected
}

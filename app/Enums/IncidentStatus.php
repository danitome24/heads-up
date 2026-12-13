<?php

namespace App\Enums;

/**
 * An incident is `open` until a member resolves it. Resolved incidents are read-only history.
 */
enum IncidentStatus: string
{
    case Open = 'open';
    case Resolved = 'resolved';
}

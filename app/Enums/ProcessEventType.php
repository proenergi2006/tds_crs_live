<?php

namespace App\Enums;

enum ProcessEventType: string
{
    case AllocationSubmitted = 'allocation.submitted';
    case AllocationWithdrawn = 'allocation.withdrawn';
    case AllocationRejected = 'allocation.rejected';
    case VolumeReturned = 'volume.returned';
}

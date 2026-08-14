<?php

namespace App\Enums;

enum ErpStatus: string
{
    case NotSynced = 'NOT_SYNCED';
    case Synced = 'SYNCED';
    case Failed = 'FAILED';
}

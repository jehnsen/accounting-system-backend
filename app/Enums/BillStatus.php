<?php

namespace App\Enums;

enum BillStatus: string
{
    case Draft = 'Draft';
    case AwaitingApproval = 'Awaiting_Approval';
    case Approved = 'Approved';
    case Paid = 'Paid';
}

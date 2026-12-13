<?php

namespace App\Enums;

enum ChangeRequestStatus: string
{
    case PendingReview = 'pending_review';
    case ClosedIncluded = 'closed_included';
    case Dismissed = 'dismissed';
    case AwaitingClient = 'awaiting_client';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::PendingReview => 'Pending review',
            self::ClosedIncluded => 'Closed as included',
            self::Dismissed => 'Dismissed',
            self::AwaitingClient => 'Awaiting client',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
        };
    }
}

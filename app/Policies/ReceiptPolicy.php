<?php

namespace App\Policies;

use App\Models\Receipt;
use App\Models\User;

class ReceiptPolicy
{
    public function view(User $actor, Receipt $receipt): bool
    {
        if (! $actor->can('receipts.print') && ! $actor->can('payments.view')) {
            return false;
        }

        if ($actor->can('payments.view') || $actor->can('payments.collect')) {
            return true;
        }

        if ($receipt->student && $receipt->student->user_id === $actor->id) {
            return true;
        }

        return $receipt->student?->guardians()
            ->where('guardians.user_id', $actor->id)
            ->wherePivot('is_verified', true)
            ->exists() ?? false;
    }
}

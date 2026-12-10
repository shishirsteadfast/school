<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('invoices.view');
    }

    public function view(User $actor, Invoice $invoice): bool
    {
        if (! $actor->can('invoices.view')) {
            return false;
        }

        if ($actor->can('invoices.create') || $actor->can('payments.collect') || $actor->can('students.view')) {
            return true;
        }

        if ($invoice->student && $invoice->student->user_id === $actor->id) {
            return true;
        }

        return $invoice->student?->guardians()
            ->where('guardians.user_id', $actor->id)
            ->wherePivot('is_verified', true)
            ->exists() ?? false;
    }

    public function create(User $actor): bool
    {
        return $actor->can('invoices.create');
    }

    public function cancel(User $actor, Invoice $invoice): bool
    {
        return $actor->can('invoices.cancel');
    }
}

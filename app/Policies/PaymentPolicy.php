<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function viewProof(User $user, Payment $payment): bool
    {
        return $user->isAdmin() || $payment->sale?->customer_id === $user->user_id;
    }

    public function verify(User $user, Payment $payment): bool
    {
        return $user->isAdmin();
    }
}

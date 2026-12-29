<?php

namespace App\Policies;

use App\Enums\SaleStatus;
use App\Models\Sale;
use App\Models\User;

class SalePolicy
{
    public function view(User $user, Sale $sale): bool
    {
        return $user->isAdmin() || $sale->customer_id === $user->user_id;
    }

    public function pay(User $user, Sale $sale): bool
    {
        if ($sale->status === SaleStatus::Cancelled) {
            return false;
        }

        return $user->isAdmin() || $sale->customer_id === $user->user_id;
    }

    public function submitTestimonial(User $user, Sale $sale): bool
    {
        return $user->isCustomer()
            && $sale->customer_id === $user->user_id
            && $sale->status === SaleStatus::Completed
            && $sale->testimonial()->doesntExist();
    }
}

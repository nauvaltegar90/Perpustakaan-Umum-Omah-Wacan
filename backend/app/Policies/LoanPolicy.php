<?php

namespace App\Policies;

use App\Models\Loan;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class LoanPolicy
{
    /** Staf melihat semua; anggota hanya miliknya, selain itu 404. */
    public function view(User $user, Loan $loan): Response
    {
        if ($user->isStaff()) {
            return Response::allow();
        }

        return $user->member && $user->member->id === $loan->member_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /** BR-35: aturannya sama dengan view; status diperiksa di Service. */
    public function cancel(User $user, Loan $loan): Response
    {
        return $this->view($user, $loan);
    }
}

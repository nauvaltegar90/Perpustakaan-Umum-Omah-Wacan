<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LoanResource;
use App\Models\Fine;
use App\Models\Loan;

class DashboardController extends Controller
{
    public function stats()
    {
        $expiringSoon = Loan::query()->with(Loan::WITH)
            ->where('status', Loan::STATUS_RESERVED)
            ->orderBy('pickup_deadline')
            ->limit(5)
            ->get();

        $lateLoans = Loan::query()->with(Loan::WITH)
            ->late()
            ->orderBy('due_date')
            ->limit(5)
            ->get();

        return response()->json(['data' => [
            'pending_pickup' => Loan::where('status', Loan::STATUS_RESERVED)->count(),
            'borrowed' => Loan::where('status', Loan::STATUS_BORROWED)->count(),
            'late' => Loan::late()->count(),
            'unpaid_fines_total' => (int) Fine::unpaid()->sum('amount'),
            'expiring_soon' => LoanResource::collection($expiringSoon)->resolve(),
            'late_loans' => LoanResource::collection($lateLoans)->resolve(),
        ]]);
    }
}

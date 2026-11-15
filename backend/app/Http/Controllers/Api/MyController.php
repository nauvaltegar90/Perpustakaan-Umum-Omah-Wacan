<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\FineResource;
use App\Http\Resources\LoanResource;
use App\Models\Fine;
use App\Models\Loan;
use App\Services\SettingService;
use Illuminate\Http\Request;

/** Seluruh data selalu disaring dengan anggota yang sedang login. */
class MyController extends Controller
{
    public function __construct(private SettingService $settings) {}

    /** group: active (bawaan) atau history. */
    public function loans(Request $request)
    {
        $active = $request->query('group', 'active') !== 'history';

        $loans = Loan::query()
            ->with(Loan::WITH)
            ->where('member_id', $request->user()->member->id)
            ->when(
                $active,
                fn ($q) => $q->active(),
                fn ($q) => $q->whereNotIn('status', Loan::STATUS_ACTIVE),
            )
            ->latest('created_at')
            ->latest('id')
            ->paginate($this->perPage($request));

        return LoanResource::collection($loans);
    }

    public function quota(Request $request)
    {
        return response()->json(['data' => [
            'active' => $request->user()->member->activeBookCount(),
            'max' => $this->settings->int('max_books'),
        ]]);
    }

    public function fines(Request $request)
    {
        $memberId = $request->user()->member->id;

        $fines = Fine::query()
            ->with(['loanItem.loan.member.user', 'loanItem.book', 'receivedBy'])
            ->whereHas('loanItem.loan', fn ($q) => $q->where('member_id', $memberId))
            ->latest('created_at')
            ->latest('id')
            ->get();

        return FineResource::collection($fines)->additional([
            'total_unpaid' => (int) $fines->where('payment_status', Fine::STATUS_UNPAID)->sum('amount'),
        ]);
    }
}

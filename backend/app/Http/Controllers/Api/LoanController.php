<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\HandoverLoanRequest;
use App\Http\Requests\ReturnLoanRequest;
use App\Http\Requests\StoreLoanRequest;
use App\Http\Resources\LoanResource;
use App\Models\Loan;
use App\Services\LoanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class LoanController extends Controller
{
    public function __construct(private LoanService $loans) {}

    /** Staf. Filter: status (lima status atau late) dan search (Bagian 10.6). */
    public function index(Request $request)
    {
        $status = $request->query('status');
        $term = '%'.$request->query('search').'%';

        $loans = Loan::query()
            ->with(Loan::WITH)
            ->when($status === 'late', fn ($q) => $q->late())
            ->when(
                in_array($status, [
                    Loan::STATUS_RESERVED, Loan::STATUS_BORROWED, Loan::STATUS_RETURNED,
                    Loan::STATUS_EXPIRED, Loan::STATUS_CANCELLED,
                ], true),
                fn ($q) => $q->where('status', $status),
            )
            ->when($request->filled('search'), fn ($q) => $q->where(
                fn ($q) => $q
                    ->whereHas('member', fn ($m) => $m->where('member_number', 'like', $term))
                    ->orWhereHas('member.user', fn ($u) => $u->where('name', 'like', $term))
                    ->orWhereHas('items.book', fn ($b) => $b->where('title', 'like', $term))
            ))
            ->latest('created_at')
            ->latest('id')
            ->paginate($this->perPage($request));

        return LoanResource::collection($loans);
    }

    /** member_id diambil dari token, tidak pernah dari klien. */
    public function store(StoreLoanRequest $request)
    {
        $loan = $this->loans->place($request->user()->member, $request->validated('book_ids'));

        return (new LoanResource($loan))->response()->setStatusCode(201);
    }

    public function show(Loan $loan)
    {
        Gate::authorize('view', $loan);

        return new LoanResource($loan->load(Loan::WITH));
    }

    public function handover(HandoverLoanRequest $request, Loan $loan)
    {
        return new LoanResource(
            $this->loans->handover(
                $loan,
                $request->user(),
                $request->identityType(),
                $request->pickupCode(),
                $request->pickupCodeSkipped(),
            )
        );
    }

    public function returnItems(ReturnLoanRequest $request, Loan $loan)
    {
        return new LoanResource(
            $this->loans->returnItems($loan, $request->validated('items'), $request->user())
        );
    }

    public function cancel(Loan $loan)
    {
        Gate::authorize('cancel', $loan);

        return new LoanResource($this->loans->cancel($loan));
    }

    public function pay(Request $request, Loan $loan)
    {
        $result = $this->loans->pay($loan, $request->user());

        return (new LoanResource($result['loan']))
            ->additional(['total_paid' => $result['total_paid']]);
    }
}

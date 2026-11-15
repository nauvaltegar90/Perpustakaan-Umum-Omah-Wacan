<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateConditionRequest;
use App\Http\Resources\LoanItemResource;
use App\Models\LoanItem;
use App\Services\LoanService;
use Illuminate\Http\Request;

class LoanItemController extends Controller
{
    public function __construct(private LoanService $loans) {}

    // replace() [Fase 2] ditambahkan di Tahap 11.

    public function updateCondition(UpdateConditionRequest $request, LoanItem $loanItem)
    {
        $item = $this->loans->correctCondition(
            $loanItem,
            $request->validated('condition'),
            $request->user(),
        );

        return new LoanItemResource($item);
    }

    /** [Fase 2] BR-32, BR-33. Hak akses dijaga middleware role pada route. */
    public function replace(LoanItem $loanItem, Request $request, LoanService $loans)
    {
        return new LoanItemResource(
            $loans->replace($loanItem, $request->user())
        );
    }
}

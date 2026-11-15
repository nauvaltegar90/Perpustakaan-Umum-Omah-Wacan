<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\FineResource;
use App\Models\Fine;
use Illuminate\Http\Request;

class FineController extends Controller
{
    /** Filter: payment_status, type, search (nama atau nomor anggota). */
    public function index(Request $request)
    {
        $term = '%'.$request->query('search').'%';

        $fines = Fine::query()
            ->with(['loanItem.loan.member.user', 'loanItem.book', 'receivedBy'])
            ->when($request->filled('payment_status'), fn ($q) => $q->where('payment_status', $request->query('payment_status')))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->query('type')))
            ->when($request->filled('search'), fn ($q) => $q->where(
                fn ($q) => $q
                    ->whereHas('loanItem.loan.member', fn ($m) => $m->where('member_number', 'like', $term))
                    ->orWhereHas('loanItem.loan.member.user', fn ($u) => $u->where('name', 'like', $term))
            ))
            ->latest('created_at')
            ->latest('id')
            ->paginate($this->perPage($request));

        return FineResource::collection($fines);
    }
}

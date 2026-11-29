<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ResetMemberPasswordRequest;
use App\Http\Requests\StoreMemberRequest;
use App\Http\Requests\UpdateMemberRequest;
use App\Http\Requests\VerifyIdentityRequest;
use App\Http\Resources\MemberResource;
use App\Models\Member;
use App\Services\MemberService;
use Illuminate\Http\Request;

class MemberController extends Controller
{
    public function __construct(private MemberService $members) {}

    /** Filter: search (nama, email, member_number) dan status (Bagian 10.6). */
    public function index(Request $request)
    {
        $term = '%'.$request->query('search').'%';

        $members = Member::query()
            ->with('user')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->query('identity') === 'unverified', fn ($q) => $q->whereNull('identity_verified_at'))
            ->when($request->query('identity') === 'verified', fn ($q) => $q->whereNotNull('identity_verified_at'))
            ->when($request->filled('search'), fn ($q) => $q->where(
                fn ($q) => $q->where('member_number', 'like', $term)
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term)->orWhere('email', 'like', $term))
            ))
            ->orderBy('member_number')
            ->paginate($this->perPage($request));

        return MemberResource::collection($members);
    }

    public function show(Member $member)
    {
        return new MemberResource($member->load('user'));
    }

    public function store(StoreMemberRequest $request)
    {
        // Didaftarkan petugas di meja: kartu identitas sudah dilihat.
        $member = $this->members->register($request->validated(), $request->user());

        return (new MemberResource($member))->response()->setStatusCode(201);
    }

    public function verifyIdentity(VerifyIdentityRequest $request, Member $member)
    {
        return new MemberResource(
            $this->members->verifyIdentity($member, $request->validated('identity_type'), $request->user())
        );
    }

    public function update(UpdateMemberRequest $request, Member $member)
    {
        return new MemberResource($this->members->update($member, $request->validated()));
    }

    public function resetPassword(ResetMemberPasswordRequest $request, Member $member)
    {
        $this->members->resetPassword($member, $request->validated('password'));

        return response()->json(['message' => 'Kata sandi anggota berhasil diatur ulang.']);
    }

    public function deactivate(Member $member)
    {
        return new MemberResource($this->members->deactivate($member));
    }

    public function activate(Member $member)
    {
        return new MemberResource($this->members->activate($member));
    }

    public function destroy(Member $member)
    {
        $this->members->delete($member);

        return $this->deleted();
    }
}

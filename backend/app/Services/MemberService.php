<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MemberService
{
    /**
     * BR-45, BR-46: users + members dalam satu transaksi, nomor AGT-0001 dari id.
     * $staff terisi bila petugas mendaftarkan di meja: kartu identitas sudah dilihat,
     * jadi langsung terverifikasi. Daftar mandiri ($staff null) belum terverifikasi.
     */
    public function register(array $data, ?User $staff = null): Member
    {
        return DB::transaction(function () use ($data, $staff) {
            $user = (new User)->forceFill([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => User::ROLE_MEMBER,
                // Daftar mandiri: email dibuktikan dulu lewat OTP. Didaftarkan petugas: langsung terverifikasi.
                'email_verified_at' => $staff ? now() : null,
            ]);
            $user->save();

            $member = $user->member()->create([
                'member_number' => 'TMP-'.Str::random(12),
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'status' => Member::STATUS_ACTIVE,
                'identity_type' => $data['identity_type'] ?? null,
                'identity_verified_at' => $staff ? now() : null,
                'identity_verified_by' => $staff?->id,
            ]);

            $member->update(['member_number' => sprintf('AGT-%04d', $member->id)]);

            return $member->load('user');
        });
    }

    /** Petugas sudah mencocokkan kartu identitas dengan nama anggota; cukup sekali. */
    public function verifyIdentity(Member $member, string $type, User $staff): Member
    {
        return DB::transaction(function () use ($member, $type, $staff) {
            $member = Member::whereKey($member->id)->lockForUpdate()->firstOrFail();

            if ($member->isIdentityVerified()) {
                throw new BusinessRuleException(
                    'IDENTITY_ALREADY_VERIFIED',
                    'Identitas anggota ini sudah diverifikasi.',
                    409,
                );
            }

            $this->markVerified($member, $type, $staff);

            return $member->load('user');
        });
    }

    /** Dipakai juga saat penyerahan buku pertama (LoanService::handover). */
    public function markVerified(Member $member, string $type, User $staff): void
    {
        $member->update([
            'identity_type' => $type,
            'identity_verified_at' => now(),
            'identity_verified_by' => $staff->id,
        ]);
    }

    public function update(Member $member, array $data): Member
    {
        return DB::transaction(function () use ($member, $data) {
            $member->user->update(Arr::only($data, ['name', 'email']));
            $member->update(Arr::only($data, ['phone', 'address']));

            return $member->load('user');
        });
    }

    /** Sandi baru diketik anggota di meja; token lama dicabut. */
    public function resetPassword(Member $member, string $password): void
    {
        DB::transaction(function () use ($member, $password) {
            $member->user->update(['password' => $password]);
            $member->user->tokens()->delete();
        });
    }

    /** BR-48, BR-49. */
    public function deactivate(Member $member): Member
    {
        return DB::transaction(function () use ($member) {
            $member = Member::whereKey($member->id)->lockForUpdate()->firstOrFail();

            if ($member->loans()->active()->exists()) {
                throw new BusinessRuleException(
                    'MEMBER_HAS_ACTIVE_LOANS',
                    'Anggota masih memiliki pesanan atau pinjaman aktif.',
                    409,
                );
            }

            $member->update(['status' => Member::STATUS_INACTIVE]);
            $member->user->tokens()->delete();

            return $member->load('user');
        });
    }

    public function activate(Member $member): Member
    {
        $member->update(['status' => Member::STATUS_ACTIVE]);

        return $member->load('user');
    }

    /** BR-50: anggota yang punya transaksi dinonaktifkan, bukan dihapus. */
    public function delete(Member $member): void
    {
        if ($member->loans()->exists()) {
            throw BusinessRuleException::inUse();
        }

        DB::transaction(function () use ($member) {
            $user = $member->user;
            $user->tokens()->delete();
            $user->delete(); // baris members ikut terhapus (ON DELETE CASCADE)
        });
    }
}

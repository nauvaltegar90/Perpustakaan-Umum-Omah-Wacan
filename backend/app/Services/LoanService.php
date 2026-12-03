<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Book;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** BR-01 sampai BR-18 dan BR-29 sampai BR-38 (Fase 1 dan 2). */
class LoanService
{
    public function __construct(
        private SettingService $settings,
        private FineService $fines,
        private MemberService $members,
    ) {}

    // ------------------------------------------------------------ pemesanan

    /** BR-01 sampai BR-07. */
    public function place(Member $member, array $bookIds): Loan
    {
        $bookIds = array_values(array_unique(array_map('intval', $bookIds)));
        sort($bookIds); // urutan tetap mencegah kebuntuan (deadlock) antar permintaan

        return DB::transaction(function () use ($member, $bookIds) {
            // BR-06: baris anggota dikunci agar dua permintaan tidak sama-sama lolos kuota.
            $member = Member::whereKey($member->id)->lockForUpdate()->firstOrFail();

            if ($member->status !== Member::STATUS_ACTIVE) {
                throw new BusinessRuleException(
                    'ACCOUNT_INACTIVE',
                    'Akun kamu sedang tidak aktif. Hubungi petugas Omah Wacan.',
                    403,
                );
            }

            // BR-02: urutan pemeriksaan tetap, pelanggaran pertama menghentikan proses.
            $this->guardNoUnpaidFine($member);
            $this->guardTitlesNotActive($member, $bookIds);
            $this->guardQuota($member, count($bookIds));

            // BR-06, BR-07: pembaruan atomik bersyarat; satu gagal, seluruh transaksi dibatalkan.
            foreach ($bookIds as $bookId) {
                $taken = Book::whereKey($bookId)
                    ->where('available_copies', '>', 0)
                    ->decrement('available_copies');

                if ($taken === 0) {
                    $title = Book::whereKey($bookId)->value('title');

                    throw new BusinessRuleException(
                        'OUT_OF_STOCK',
                        "Stok buku \"{$title}\" sedang habis.",
                    );
                }
            }

            $loan = Loan::create([
                'member_id' => $member->id,
                'reserved_at' => now(),
                'pickup_deadline' => $this->pickupDeadline(),
                'status' => Loan::STATUS_RESERVED,
            ]);

            foreach ($bookIds as $bookId) {
                $loan->items()->create(['book_id' => $bookId]);
            }

            return $loan->load(Loan::WITH);
        });
    }

    // ------------------------------------------------------------ penyerahan

    /**
     * BR-08 sampai BR-12. Anggota yang daftar sendiri belum terverifikasi: buku baru
     * boleh diserahkan setelah petugas mencocokkan kartu identitas ($identityType).
     *
     * Kode pengambilan: petugas memasukkan kode yang ditunjukkan anggota. Bila anggota
     * tidak membawanya, petugas boleh melewatinya ($skipPickupCode) setelah mengecek
     * lewat akun anggota; caranya dicatat di pickup_method beserta handed_over_by.
     */
    public function handover(
        Loan $loan,
        User $staff,
        ?string $identityType = null,
        ?string $pickupCode = null,
        bool $skipPickupCode = false,
    ): Loan {
        return DB::transaction(function () use ($loan, $staff, $identityType, $pickupCode, $skipPickupCode) {
            $loan = $this->lockLoan($loan);
            $this->guardStatus($loan, [Loan::STATUS_RESERVED]);

            if (now()->greaterThan($loan->pickup_deadline)) {
                throw new BusinessRuleException(
                    'PICKUP_DEADLINE_PASSED',
                    'Pesanan sudah melewati batas ambil dan akan dikadaluarsakan.',
                    409,
                );
            }

            $pickupMethod = $this->checkPickupCode($loan, $pickupCode, $skipPickupCode);

            $member = Member::whereKey($loan->member_id)->lockForUpdate()->firstOrFail();

            if (! $member->isIdentityVerified()) {
                if ($identityType === null) {
                    throw new BusinessRuleException(
                        'IDENTITY_CHECK_REQUIRED',
                        'Cocokkan kartu identitas anggota sebelum menyerahkan buku.',
                    );
                }

                $this->members->markVerified($member, $identityType, $staff);
            }

            $loan->update([
                'status' => Loan::STATUS_BORROWED,
                'borrowed_at' => today(),
                'due_date' => today()->addDays($this->settings->int('loan_days')), // BR-11
                'handed_over_by' => $staff->id,
                'pickup_method' => $pickupMethod,
                'pickup_code' => null, // sudah terpakai; tidak disimpan lebih lama dari perlu
            ]);

            return $loan->load(Loan::WITH);
        });
    }

    private function checkPickupCode(Loan $loan, ?string $pickupCode, bool $skip): string
    {
        if ($skip) {
            return Loan::PICKUP_BY_ACCOUNT;
        }

        if (blank($pickupCode)) {
            throw new BusinessRuleException(
                'PICKUP_CODE_REQUIRED',
                'Masukkan kode pengambilan dari anggota sebelum menyerahkan buku.',
            );
        }

        if (! $loan->pickupCodeMatches($pickupCode)) {
            throw new BusinessRuleException(
                'PICKUP_CODE_INVALID',
                'Kode pengambilan tidak cocok dengan pesanan ini.',
            );
        }

        return Loan::PICKUP_BY_CODE;
    }

    // ----------------------------------------------------------- pengembalian

    /**
     * BR-13 sampai BR-18, BR-19 sampai BR-26 (Fase 1).
     *
     * @param  array<int, array{loan_item_id:int, condition?:string|null}>  $items
     */
    public function returnItems(Loan $loan, array $items, User $staff): Loan
    {
        return DB::transaction(function () use ($loan, $items, $staff) {
            $loan = $this->lockLoan($loan);
            $this->guardStatus($loan, [Loan::STATUS_BORROWED]);

            $today = today();

            foreach ($items as $row) {
                $item = LoanItem::where('loan_id', $loan->id)
                    ->whereKey($row['loan_item_id'])
                    ->lockForUpdate()
                    ->first();

                if (! $item || $item->returned_at !== null) {
                    throw new BusinessRuleException(
                        'ITEM_NOT_FOUND',
                        'Buku tidak ditemukan pada transaksi ini.',
                    );
                }

                $condition = $row['condition'] ?? LoanItem::CONDITION_GOOD;
                $good = $condition === LoanItem::CONDITION_GOOD;

                // BR-15, BR-16, BR-17 [Fase 2]: buku baik langsung selesai; buku
                // rusak atau hilang menunggu pembayaran atau buku pengganti.
                $item->update([
                    'returned_at' => $today,
                    'condition' => $condition,
                    'received_by' => $staff->id,
                    'settled_at' => $good ? $today : null,
                    'settlement' => $good ? LoanItem::SETTLEMENT_RETURNED : null,
                ]);

                // Tabel stok (Modul 7.7).
                $good
                    ? Book::whereKey($item->book_id)->increment('available_copies')
                    : Book::whereKey($item->book_id)->decrement('total_copies');

                $item->setRelation('loan', $loan);
                $this->fines->createForItem($item);
            }

            $this->syncLoanStatus($loan); // BR-18

            return $loan->refresh()->load(Loan::WITH);
        });
    }

    // ------------------------------------------------------------- pembatalan

    /** BR-35, BR-36. Hak membatalkan diperiksa LoanPolicy di controller. */
    public function cancel(Loan $loan): Loan
    {
        return DB::transaction(function () use ($loan) {
            $loan = $this->lockLoan($loan);
            $this->guardStatus($loan, [Loan::STATUS_RESERVED]);

            foreach ($loan->items()->get() as $item) {
                Book::whereKey($item->book_id)->increment('available_copies');
            }

            $loan->update(['status' => Loan::STATUS_CANCELLED]);

            return $loan->load(Loan::WITH);
        });
    }

    // -------------------------------------------------------------- pembayaran

    /**
     * BR-29, BR-30: seluruh denda unpaid pada transaksi dibayar sekaligus.
     *
     * @return array{loan: Loan, total_paid: int}
     */
    public function pay(Loan $loan, User $staff): array
    {
        return DB::transaction(function () use ($loan, $staff) {
            $loan = $this->lockLoan($loan);

            // BR-31 [Fase 2]: buku rusak atau hilang yang belum selesai ikut
            // diselesaikan; denda terlambat dihitung sampai hari ini lebih dulu.
            $pending = LoanItem::where('loan_id', $loan->id)
                ->whereNotNull('returned_at')
                ->whereNull('settled_at')
                ->lockForUpdate()
                ->get();

            foreach ($pending as $item) {
                $item->setRelation('loan', $loan);
                $this->fines->createLateFineUntil($item, now());
            }

            $fines = Fine::unpaid()
                ->whereIn('loan_item_id', LoanItem::where('loan_id', $loan->id)->select('id'))
                ->lockForUpdate()
                ->get();

            if ($fines->isEmpty()) {
                throw new BusinessRuleException(
                    'INVALID_STATUS',
                    'Tidak ada denda yang perlu dibayar.',
                    409,
                );
            }

            Fine::whereIn('id', $fines->pluck('id'))->update([
                'payment_status' => Fine::STATUS_PAID,
                'paid_at' => now(),
                'received_by' => $staff->id,
            ]);

            if ($pending->isNotEmpty()) {
                LoanItem::whereIn('id', $pending->pluck('id'))->update([
                    'settled_at' => today(),
                    'settlement' => LoanItem::SETTLEMENT_PAID,
                ]);
            }

            $this->syncLoanStatus($loan);

            return [
                'loan' => $loan->load(Loan::WITH),
                'total_paid' => (int) $fines->sum('amount'),
            ];
        });
    }

    // ---------------------------------------------------------- buku pengganti

    /**
     * BR-32, BR-33 [Fase 2]: denda damaged atau lost menjadi waived, denda
     * terlambat dibuat sampai hari ini dan tetap unpaid (K-24), stok bertambah 1.
     */
    public function replace(LoanItem $item, User $staff): LoanItem
    {
        return DB::transaction(function () use ($item, $staff) {
            $item = LoanItem::whereKey($item->id)->lockForUpdate()->firstOrFail();
            $loan = $this->lockLoan($item->loan);

            $pending = $item->returned_at !== null
                && $item->settled_at === null
                && $item->condition !== LoanItem::CONDITION_GOOD;

            if (! $pending) {
                throw new BusinessRuleException(
                    'INVALID_STATUS',
                    'Buku ini tidak sedang menunggu penyelesaian.',
                    409,
                );
            }

            $book = Book::whereKey($item->book_id)->lockForUpdate()->firstOrFail();

            if ($book->print_status === 'out_of_print') {
                throw new BusinessRuleException(
                    'OUT_OF_PRINT',
                    'Buku ini sudah tidak diterbitkan, sehingga hanya dapat diselesaikan dengan pembayaran.',
                    409,
                );
            }

            $item->setRelation('loan', $loan);
            $this->fines->createLateFineUntil($item, now());

            Fine::where('loan_item_id', $item->id)
                ->whereIn('type', [Fine::TYPE_DAMAGED, Fine::TYPE_LOST])
                ->where('payment_status', Fine::STATUS_UNPAID)
                ->update(['payment_status' => 'waived']);

            $item->update(['settled_at' => today(), 'settlement' => 'replaced']);

            Book::whereKey($item->book_id)->increment('total_copies');
            Book::whereKey($item->book_id)->increment('available_copies');

            $this->syncLoanStatus($loan);

            Log::info('Buku pengganti diterima', [
                'loan_item_id' => $item->id,
                'staff_id' => $staff->id,
            ]);

            return $item->load(['book', 'receivedBy', 'loan', 'fines.loanItem']);
        });
    }

    // ----------------------------------------------------------- koreksi kondisi

    /**
     * BR-34 (K-28): hanya admin, hanya selama seluruh denda buku itu unpaid.
     * Efek stok kondisi lama dibalik, denda lama dihapus, denda baru dibuat.
     * Parameter $admin ditambahkan agar koreksi tercatat di log (K-28).
     */
    public function correctCondition(LoanItem $item, string $condition, User $admin): LoanItem
    {
        return DB::transaction(function () use ($item, $condition, $admin) {
            $item = LoanItem::whereKey($item->id)->lockForUpdate()->firstOrFail();
            $loan = $this->lockLoan($item->loan);

            if ($item->returned_at === null) {
                throw new BusinessRuleException('INVALID_STATUS', 'Buku ini belum dikembalikan.', 409);
            }

            if ($item->fines()->where('payment_status', '!=', Fine::STATUS_UNPAID)->exists()) {
                throw new BusinessRuleException(
                    'INVALID_STATUS',
                    'Denda buku ini sudah dibayar sehingga tidak dapat dikoreksi.',
                    409,
                );
            }

            $old = $item->condition;

            if ($old !== $condition) {
                $this->reverseAndApplyStock($item->book_id, $old, $condition);
            }

            $good = $condition === LoanItem::CONDITION_GOOD;

            $item->fines()->delete();
            $item->update([
                'condition' => $condition,
                // [Fase 2] good langsung selesai; rusak atau hilang menunggu penyelesaian.
                'settled_at' => $good ? $item->returned_at : null,
                'settlement' => $good ? LoanItem::SETTLEMENT_RETURNED : null,
            ]);

            $item->setRelation('loan', $loan);
            $this->fines->createForItem($item);
            $this->syncLoanStatus($loan);

            Log::info('Koreksi kondisi buku', [
                'loan_item_id' => $item->id,
                'dari' => $old,
                'menjadi' => $condition,
                'admin_id' => $admin->id,
            ]);

            return $item->load(['book', 'receivedBy', 'loan', 'fines.loanItem']);
        });
    }

    // ------------------------------------------------------------ kadaluarsa

    /**
     * BR-37, BR-38 (Modul 17.3). Dipanggil command reservations:expire.
     * Tiap pesanan memakai transaksi sendiri agar satu kegagalan tidak
     * membatalkan yang lain; yang gagal dicoba lagi pada putaran berikutnya.
     *
     * @return int jumlah pesanan yang berhasil dikadaluarsakan
     */
    public function expireOverdue(): int
    {
        $ids = Loan::where('status', Loan::STATUS_RESERVED)
            ->where('pickup_deadline', '<', now())
            ->pluck('id');

        $expired = 0;

        foreach ($ids as $id) {
            try {
                $expired += DB::transaction(function () use ($id) {
                    $loan = Loan::whereKey($id)->lockForUpdate()->first();

                    // BR-38: periksa ulang setelah dikunci; yang baru diserahkan
                    // atau dibatalkan dilewati.
                    if (! $loan || $loan->status !== Loan::STATUS_RESERVED) {
                        return 0;
                    }

                    foreach ($loan->items()->get() as $item) {
                        Book::whereKey($item->book_id)->increment('available_copies');
                    }

                    $loan->update(['status' => Loan::STATUS_EXPIRED]);

                    return 1;
                });
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $expired;
    }

    // ------------------------------------------------------------- pembantu

    private function reverseAndApplyStock(int $bookId, string $old, string $new): void
    {
        $book = Book::whereKey($bookId);

        // Balik efek kondisi lama.
        if ($old === LoanItem::CONDITION_GOOD) {
            $taken = (clone $book)->where('available_copies', '>', 0)->decrement('available_copies');

            if ($taken === 0) {
                throw new BusinessRuleException(
                    'INVALID_STOCK',
                    'Koreksi ditolak karena eksemplar buku ini sudah dipinjam lagi.',
                    409,
                );
            }
        } else {
            (clone $book)->increment('total_copies');
        }

        // Terapkan efek kondisi baru.
        if ($new === LoanItem::CONDITION_GOOD) {
            (clone $book)->increment('available_copies');
        } else {
            (clone $book)->decrement('total_copies');
        }
    }

    /** BR-18: transaksi returned bila semua buku selesai; dibuka lagi bila ada yang belum. */
    private function syncLoanStatus(Loan $loan): void
    {
        $open = $loan->items()->whereNull('settled_at')->exists();

        if (! $open && $loan->status === Loan::STATUS_BORROWED) {
            $loan->update(['status' => Loan::STATUS_RETURNED, 'completed_at' => today()]);
        } elseif ($open && $loan->status === Loan::STATUS_RETURNED) {
            $loan->update(['status' => Loan::STATUS_BORROWED, 'completed_at' => null]);
        }
    }

    private function lockLoan(Loan $loan): Loan
    {
        return Loan::whereKey($loan->id)->lockForUpdate()->firstOrFail();
    }

    /** Setiap aksi memeriksa status terkini di dalam transaksi (Modul 8.5). */
    private function guardStatus(Loan $loan, array $allowed): void
    {
        if (! in_array($loan->status, $allowed, true)) {
            throw new BusinessRuleException(
                'INVALID_STATUS',
                "Aksi ini tidak dapat dilakukan pada transaksi berstatus {$loan->status}.",
                409,
            );
        }
    }

    private function guardNoUnpaidFine(Member $member): void
    {
        $hasUnpaid = Fine::unpaid()
            ->whereHas('loanItem.loan', fn ($q) => $q->where('member_id', $member->id))
            ->exists();

        if ($hasUnpaid) {
            throw new BusinessRuleException(
                'UNPAID_FINE',
                'Kamu masih memiliki denda yang belum dibayar. Lunasi dulu di meja petugas.',
            );
        }
    }

    private function guardTitlesNotActive(Member $member, array $bookIds): void
    {
        $active = LoanItem::query()
            ->whereIn('book_id', $bookIds)
            ->whereNull('settled_at')
            ->whereHas('loan', fn ($q) => $q->where('member_id', $member->id)->active())
            ->with('book')
            ->first();

        if ($active) {
            throw new BusinessRuleException(
                'TITLE_ALREADY_ACTIVE',
                "Buku \"{$active->book->title}\" masih kamu pesan atau pinjam.",
            );
        }
    }

    private function guardQuota(Member $member, int $count): void
    {
        $active = $member->activeBookCount();
        $max = $this->settings->int('max_books');

        if ($active + $count > $max) {
            throw new BusinessRuleException(
                'BOOK_LIMIT_REACHED',
                "Batas peminjaman tercapai: kamu memiliki {$active} buku aktif (maksimal {$max}).",
            );
        }
    }

    /** BR-04: jam closing_time pada hari ke-pickup_days setelah pemesanan. */
    private function pickupDeadline()
    {
        return now()
            ->addDays($this->settings->int('pickup_days'))
            ->setTimeFromTimeString($this->settings->time('closing_time'));
    }
}

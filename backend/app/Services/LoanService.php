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

/** BR-01 sampai BR-18 dan BR-29 sampai BR-36 (Fase 1). */
class LoanService
{
    public function __construct(
        private SettingService $settings,
        private FineService $fines,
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

    /** BR-08 sampai BR-12. */
    public function handover(Loan $loan, User $staff): Loan
    {
        return DB::transaction(function () use ($loan, $staff) {
            $loan = $this->lockLoan($loan);
            $this->guardStatus($loan, [Loan::STATUS_RESERVED]);

            if (now()->greaterThan($loan->pickup_deadline)) {
                throw new BusinessRuleException(
                    'PICKUP_DEADLINE_PASSED',
                    'Pesanan sudah melewati batas ambil dan akan dikadaluarsakan.',
                    409,
                );
            }

            $loan->update([
                'status' => Loan::STATUS_BORROWED,
                'borrowed_at' => today(),
                'due_date' => today()->addDays($this->settings->int('loan_days')), // BR-11
                'handed_over_by' => $staff->id,
            ]);

            return $loan->load(Loan::WITH);
        });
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

                // BR-15, BR-16, BR-17 [Fase 1]: semua item langsung selesai.
                $item->update([
                    'returned_at' => $today,
                    'condition' => $condition,
                    'received_by' => $staff->id,
                    'settled_at' => $today,
                    'settlement' => $good ? LoanItem::SETTLEMENT_RETURNED : LoanItem::SETTLEMENT_PAID,
                ]);

                // Tabel stok (Modul 7.7).
                $good
                    ? Book::whereKey($item->book_id)->increment('available_copies')
                    : Book::whereKey($item->book_id)->decrement('total_copies');

                $item->setRelation('loan', $loan);
                $this->fines->createForItem($item);
            }

            // BR-18
            if (! $loan->items()->whereNull('settled_at')->exists()) {
                $loan->update([
                    'status' => Loan::STATUS_RETURNED,
                    'completed_at' => $today,
                ]);
            }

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

            return [
                'loan' => $loan->load(Loan::WITH),
                'total_paid' => (int) $fines->sum('amount'),
            ];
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

            $item->fines()->delete();
            $item->update([
                'condition' => $condition,
                'settlement' => $condition === LoanItem::CONDITION_GOOD
                    ? LoanItem::SETTLEMENT_RETURNED
                    : LoanItem::SETTLEMENT_PAID,
            ]);

            $item->setRelation('loan', $loan);
            $this->fines->createForItem($item);

            Log::info('Koreksi kondisi buku', [
                'loan_item_id' => $item->id,
                'dari' => $old,
                'menjadi' => $condition,
                'admin_id' => $admin->id,
            ]);

            return $item->load(['book', 'receivedBy', 'fines.loanItem']);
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

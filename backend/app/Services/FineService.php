<?php

namespace App\Services;

use App\Models\Fine;
use App\Models\LoanItem;
use Illuminate\Support\Carbon;

/** BR-19 sampai BR-28 (Fase 1 dan 2). */
class FineService
{
    public function __construct(private SettingService $settings) {}

    /**
     * BR-20: selisih hari kalender antara tanggal acuan dan due_date.
     * Mengembalikan null bila tidak terlambat (BR-24, BR-26).
     * Relasi loan pada $item harus sudah tersedia.
     */
    public function lateFineFor(LoanItem $item, Carbon $reference): ?array
    {
        $due = $item->loan->due_date->copy()->startOfDay();
        $days = (int) $due->diffInDays($reference->copy()->startOfDay(), false);

        if ($days <= 0) {
            return null;
        }

        return [
            'late_days' => $days,
            'amount' => $days * $this->settings->int('late_fine_per_day'),
        ];
    }

    /**
     * Denda untuk satu buku yang baru dikembalikan (BR-21, BR-27).
     * - good: denda terlambat dihitung sampai returned_at.
     * - damaged/lost: hanya denda kondisi. Denda terlambat belum dibuat
     *   dan terus berjalan sampai buku diselesaikan (bayar atau pengganti).
     * Nominal disimpan sebagai hasil (BR-25).
     */
    public function createForItem(LoanItem $item): void
    {
        if ($item->condition === LoanItem::CONDITION_GOOD) {
            $this->createLateFineUntil($item, $item->returned_at);

            return;
        }

        $byCondition = [
            LoanItem::CONDITION_DAMAGED => [Fine::TYPE_DAMAGED, 'damaged_fine'],
            LoanItem::CONDITION_LOST => [Fine::TYPE_LOST, 'lost_fine'],
        ];

        if (isset($byCondition[$item->condition])) {
            [$type, $key] = $byCondition[$item->condition];

            $item->fines()->create([
                'type' => $type,
                'amount' => $this->settings->int($key),
                'payment_status' => Fine::STATUS_UNPAID,
            ]);
        }
    }

    /** BR-21 [Fase 2]: baris denda terlambat dibuat sampai tanggal penyelesaian. */
    public function createLateFineUntil(LoanItem $item, Carbon $reference): void
    {
        if ($late = $this->lateFineFor($item, $reference)) {
            $item->fines()->create([
                'type' => Fine::TYPE_LATE,
                'payment_status' => Fine::STATUS_UNPAID,
            ] + $late);
        }
    }

    /**
     * BR-27 [Fase 2]: perkiraan denda terlambat yang masih berjalan untuk buku
     * rusak atau hilang yang belum selesai. Dihitung saat dibaca, tidak disimpan.
     */
    public function runningLateFine(LoanItem $item): int
    {
        if ($item->returned_at === null
            || $item->settled_at !== null
            || $item->condition === LoanItem::CONDITION_GOOD) {
            return 0;
        }

        if (! $item->loan?->due_date) {
            return 0;
        }

        return $this->lateFineFor($item, now())['amount'] ?? 0;
    }
}

<?php

namespace App\Services;

use App\Models\Fine;
use App\Models\LoanItem;
use Illuminate\Support\Carbon;

/** BR-19 sampai BR-28 (Fase 1). */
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
     * Membuat baris denda untuk satu buku yang baru dikembalikan.
     * Fase 1: tanggal acuan denda terlambat selalu returned_at (BR-21).
     * Nominal disimpan sebagai hasil (BR-25).
     */
    public function createForItem(LoanItem $item): void
    {
        if ($late = $this->lateFineFor($item, $item->returned_at)) {
            $item->fines()->create([
                'type' => Fine::TYPE_LATE,
                'payment_status' => Fine::STATUS_UNPAID,
            ] + $late);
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
}

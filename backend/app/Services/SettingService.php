<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Satu-satunya pintu ke tabel settings (BR-58). */
class SettingService
{
    private const INTEGER_KEYS = [
        'loan_days', 'pickup_days', 'max_books',
        'late_fine_per_day', 'damaged_fine', 'lost_fine',
    ];

    private const TIME_KEYS = ['opening_time', 'closing_time'];

    /** Delapan nilai dengan tipe yang benar (angka atau teks HH:MM). */
    public function all(): array
    {
        $stored = Setting::pluck('setting_value', 'setting_key');
        $result = [];

        foreach (self::INTEGER_KEYS as $key) {
            $result[$key] = (int) $this->pick($stored, $key);
        }
        foreach (self::TIME_KEYS as $key) {
            $result[$key] = $this->pick($stored, $key);
        }

        return $result;
    }

    public function int(string $key): int
    {
        return (int) $this->value($key);
    }

    /** Jam dalam format HH:MM. */
    public function time(string $key): string
    {
        return $this->value($key);
    }

    /** BR-57: pemanggil wajib memastikan hanya admin (route role:admin). */
    public function update(array $values): array
    {
        DB::transaction(function () use ($values) {
            foreach (array_merge(self::INTEGER_KEYS, self::TIME_KEYS) as $key) {
                if (array_key_exists($key, $values)) {
                    Setting::updateOrCreate(
                        ['setting_key' => $key],
                        ['setting_value' => (string) $values[$key]],
                    );
                }
            }
        });

        return $this->all();
    }

    private function value(string $key): string
    {
        return $this->pick(Setting::pluck('setting_value', 'setting_key'), $key);
    }

    private function pick(Collection $stored, string $key): string
    {
        $value = $stored->get($key);

        if ($value === null) {
            throw new RuntimeException("Pengaturan {$key} belum diisi. Jalankan SettingSeeder.");
        }

        return $value;
    }
}

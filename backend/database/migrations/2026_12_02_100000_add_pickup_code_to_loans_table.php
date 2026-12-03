<?php

use App\Models\Loan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Kode pengambilan buku. Disimpan terenkripsi (cast "encrypted"), jadi kolomnya
 * teks panjang. pickup_method mencatat cara pesanan dicocokkan saat diserahkan:
 * "code" (anggota menyebut kode) atau "account" (petugas mengecek lewat akun anggota).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->text('pickup_code')->nullable()->after('pickup_deadline');
            $table->string('pickup_method', 10)->nullable()->after('handed_over_by');
        });

        // Pesanan yang sedang menunggu diambil langsung mendapat kode.
        DB::table('loans')->where('status', Loan::STATUS_RESERVED)->whereNull('pickup_code')
            ->pluck('id')
            ->each(fn ($id) => DB::table('loans')->where('id', $id)
                ->update(['pickup_code' => Crypt::encryptString(Loan::newPickupCode())]));
    }

    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->dropColumn(['pickup_code', 'pickup_method']);
        });
    }
};

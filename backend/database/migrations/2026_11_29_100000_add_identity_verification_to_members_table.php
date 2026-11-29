<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Verifikasi kartu identitas anggota. Hanya jenis kartu yang dicatat, nomor
     * KTP/NISN/KIA tidak pernah disimpan. Anggota yang daftar sendiri mulai belum
     * terverifikasi; anggota lama (dibuat petugas) dianggap sudah.
     */
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->string('identity_type', 20)->nullable()->after('address');
            $table->timestamp('identity_verified_at')->nullable()->after('identity_type');
            $table->foreignId('identity_verified_by')->nullable()->after('identity_verified_at')
                ->constrained('users')->nullOnDelete();
        });

        DB::table('members')->update([
            'identity_verified_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)'),
        ]);
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropConstrainedForeignId('identity_verified_by');
            $table->dropColumn(['identity_type', 'identity_verified_at']);
        });
    }
};

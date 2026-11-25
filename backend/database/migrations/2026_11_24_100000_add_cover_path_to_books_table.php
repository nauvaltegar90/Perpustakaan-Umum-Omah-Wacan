<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Gambar sampul buku (opsional). Berkas disimpan di disk "local", folder covers/. */
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->string('cover_path', 255)->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn('cover_path');
        });
    }
};

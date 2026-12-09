<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Persetujuan dua tahap dan penilaian dua kategori untuk Sistem Work Order.
 *
 * - `verificator_id`: manajer divisi atau departemen yang memverifikasi tiket
 *   pada tahap pertama. `approver_id` tetap dipakai untuk tahap kedua (manajer TI).
 * - `approval_stage`: tahap yang sedang berjalan selama tiket berstatus
 *   Waiting for Approval, yaitu `verification` atau `approval`. Kosong di luar
 *   status itu.
 * - `rating_speed` dan `rating_quality`: penilaian Requester saat menutup tiket
 *   pada kategori kecepatan dan kualitas solusi, masing-masing 1 sampai 5.
 *   `satisfaction_rating` tetap diisi rata-rata keduanya (dibulatkan) supaya
 *   dashboard yang sudah ada tetap membaca satu angka.
 * - `ticket_approvals.stage`: tahap tempat sebuah keputusan diambil.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->foreignId('verificator_id')->nullable()->after('approver_id')->constrained('users')->nullOnDelete();
            $table->string('approval_stage', 20)->nullable()->after('verificator_id');
            $table->unsignedTinyInteger('rating_speed')->nullable()->after('satisfaction_rating');
            $table->unsignedTinyInteger('rating_quality')->nullable()->after('rating_speed');
        });

        Schema::table('ticket_approvals', function (Blueprint $table) {
            $table->string('stage', 20)->default('approval')->after('approver_id');
        });
    }

    public function down(): void
    {
        Schema::table('ticket_approvals', function (Blueprint $table) {
            $table->dropColumn('stage');
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verificator_id');
            $table->dropColumn(['approval_stage', 'rating_speed', 'rating_quality']);
        });
    }
};

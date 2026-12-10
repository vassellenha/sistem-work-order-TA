<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /*
     | Di PostgreSQL, ->enum() membuat kolom varchar dengan CHECK constraint.
     | Migrasi sebelumnya menambah nilai enum audit_trails lewat
     | `ALTER TABLE ... MODIFY`, yang hanya jalan di MySQL/MariaDB dan dilewati
     | di driver lain. Tanpa langkah ini, nilai baru seperti login, logout, dan
     | ticket_approval ditolak CHECK lama di PostgreSQL.
     |
     | Di MySQL, MariaDB, dan SQLite migrasi ini tidak melakukan apa pun.
     */
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
DO $$
DECLARE r record;
BEGIN
    FOR r IN
        SELECT conname FROM pg_constraint
        WHERE conrelid = 'audit_trails'::regclass AND contype = 'c'
    LOOP
        EXECUTE format('ALTER TABLE audit_trails DROP CONSTRAINT %I', r.conname);
    END LOOP;
END $$;
SQL);
    }

    public function down(): void
    {
        // Tidak ada yang dikembalikan: constraint lama memang terlalu sempit.
    }
};

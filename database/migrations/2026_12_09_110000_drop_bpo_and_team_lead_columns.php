<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Membuang kolom peninggalan lini Support BPO dan Team Lead.
 *
 * Sistem Work Order hanya memakai satu desk penanganan (Support IT), jadi
 * kolom untuk PIC BPO, level dukungan, eskalasi BPO ke IT beserta tambahan
 * waktunya, jam respons tahap IT, dan penugasan Team Lead tidak lagi dibaca
 * siapa pun.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('escalated_by_agent_id');
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn(['escalated_at', 'escalation_note', 'it_response_due_at', 'it_first_response_at', 'sla_extension_minutes']);
        });

        Schema::table('sla_policies', function (Blueprint $table) {
            $table->dropColumn('escalation_extension_minutes');
        });

        Schema::table('service_catalog_subjects', function (Blueprint $table) {
            $table->dropConstrainedForeignId('support_agent_id');
        });

        Schema::table('service_catalog_subjects', function (Blueprint $table) {
            $table->dropColumn('support_level');
        });

        Schema::table('service_catalog_subcategories', function (Blueprint $table) {
            $table->dropConstrainedForeignId('team_lead_bpo_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('service_catalog_subcategories', function (Blueprint $table) {
            $table->foreignId('team_lead_bpo_user_id')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('service_catalog_subjects', function (Blueprint $table) {
            $table->foreignId('support_agent_id')->nullable()->constrained('support_agents')->nullOnDelete();
            $table->unsignedTinyInteger('support_level')->default(1);
        });

        Schema::table('sla_policies', function (Blueprint $table) {
            $table->unsignedInteger('escalation_extension_minutes')->default(0);
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->unsignedInteger('sla_extension_minutes')->default(0);
            $table->timestamp('escalated_at')->nullable();
            $table->text('escalation_note')->nullable();
            $table->foreignId('escalated_by_agent_id')->nullable()->constrained('support_agents')->nullOnDelete();
            $table->timestamp('it_response_due_at')->nullable();
            $table->timestamp('it_first_response_at')->nullable();
        });
    }
};

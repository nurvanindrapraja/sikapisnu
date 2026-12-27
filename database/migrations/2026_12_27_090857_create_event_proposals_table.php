<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('event_proposals', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('objective');
            $table->text('description');
            $table->date('planned_date')->nullable();
            $table->string('planned_schedule');
            $table->foreignId('section_id')->nullable()->constrained('sections')->nullOnDelete();
            $table->foreignId('workgroup_id')->nullable()->constrained('workgroups')->nullOnDelete();
            $table->string('category_label')->nullable();

            // Identitas pengusul (relasi + snapshot saat pengajuan)
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete();
            $table->string('proposer_name');
            $table->string('proposer_member_number')->nullable();
            $table->string('proposer_nik', 32)->nullable();
            $table->string('proposer_phone', 32)->nullable();
            $table->string('proposer_status');
            $table->string('proposer_origin')->nullable();

            // Status persetujuan & tautan kegiatan resmi
            $table->string('status', 30)->default('menunggu')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->foreignId('event_id')->nullable()->constrained('events')->nullOnDelete();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_proposals');
    }
};

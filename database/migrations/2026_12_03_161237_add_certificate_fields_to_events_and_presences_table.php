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
        Schema::table('events', function (Blueprint $table) {
            $table->boolean('certificate_enabled')->default(true)->after('rsvp_deadline_at');
        });

        Schema::table('event_presences', function (Blueprint $table) {
            $table->string('certificate_number', 120)->nullable()->unique()->after('ip_address');
            $table->string('certificate_token', 64)->nullable()->unique()->after('certificate_number');
            $table->timestamp('certificate_issued_at')->nullable()->after('certificate_token');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('event_presences', function (Blueprint $table) {
            $table->dropUnique(['certificate_number']);
            $table->dropUnique(['certificate_token']);
            $table->dropColumn(['certificate_number', 'certificate_token', 'certificate_issued_at']);
        });

        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('certificate_enabled');
        });
    }
};

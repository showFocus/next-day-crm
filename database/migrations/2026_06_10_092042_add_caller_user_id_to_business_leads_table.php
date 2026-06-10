<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('business_leads', function (Blueprint $table) {
            $table->foreignId('caller_user_id')
                ->nullable()
                ->after('created_by_user_id')
                ->constrained('users')
                ->nullOnDelete();

            $table->index(['caller_user_id', 'last_contacted_at']);
        });

        DB::table('business_leads')
            ->where('status', 'new')
            ->update(['status' => 'prospect_added']);

        DB::table('business_leads')
            ->where('status', 'contacted')
            ->update(['status' => 'introduced']);

        DB::table('business_leads')
            ->where('status', 'appointment_booked')
            ->update(['status' => 'follow_up_booked']);

        DB::table('business_leads')
            ->where('status', 'qualified')
            ->update(['status' => 'meeting_completed']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('business_leads', function (Blueprint $table) {
            $table->dropIndex(['caller_user_id', 'last_contacted_at']);
            $table->dropConstrainedForeignId('caller_user_id');
        });

        DB::table('business_leads')
            ->where('status', 'prospect_added')
            ->update(['status' => 'new']);

        DB::table('business_leads')
            ->where('status', 'introduced')
            ->update(['status' => 'contacted']);

        DB::table('business_leads')
            ->where('status', 'follow_up_booked')
            ->update(['status' => 'appointment_booked']);

        DB::table('business_leads')
            ->where('status', 'meeting_completed')
            ->update(['status' => 'qualified']);
    }
};

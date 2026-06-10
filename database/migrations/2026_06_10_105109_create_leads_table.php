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
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('business_name');
            $table->string('website')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('category');
            $table->string('city')->nullable();
            $table->string('postcode')->nullable();
            $table->text('fit_notes')->nullable();
            $table->string('stage')->default('prospect')->index();
            $table->string('source')->default('online_research')->index();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('lost_reason')->nullable()->index();
            $table->text('lost_reason_notes')->nullable();
            $table->date('revisit_at')->nullable()->index();
            $table->timestamp('qualified_at')->nullable();
            $table->timestamp('won_at')->nullable();
            $table->timestamp('lost_at')->nullable();
            $table->string('normalized_domain')->nullable()->index();
            $table->string('normalized_phone')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['stage', 'updated_at']);
            $table->index(['owner_id', 'stage']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};

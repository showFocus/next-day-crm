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
        if ($this->assignedToIsNullable()) {
            return;
        }

        Schema::table('appointments', function (Blueprint $table) {
            $table->dropForeign(['assigned_to']);
            $table->foreignId('assigned_to')->nullable()->change();
            $table->foreign('assigned_to')->references('id')->on('users')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! $this->assignedToIsNullable()) {
            return;
        }

        Schema::table('appointments', function (Blueprint $table) {
            $table->dropForeign(['assigned_to']);
            $table->foreignId('assigned_to')->nullable(false)->change();
            $table->foreign('assigned_to')->references('id')->on('users')->restrictOnDelete();
        });
    }

    private function assignedToIsNullable(): bool
    {
        foreach (Schema::getColumns('appointments') as $column) {
            if ($column['name'] === 'assigned_to') {
                return $column['nullable'];
            }
        }

        return false;
    }
};

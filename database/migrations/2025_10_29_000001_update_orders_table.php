<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        // Columns total_amount and notes are already defined in 2025_09_24_070142_create_orders_table
        // This migration is no longer needed
    }

    public function down(): void {
        // No changes to revert
    }
};
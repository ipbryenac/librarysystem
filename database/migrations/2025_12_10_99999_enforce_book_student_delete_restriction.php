<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 🛑 CRUCIAL FIX: Changed 'transactions' to 'transaction' 🛑
        if (Schema::hasTable('transaction')) {

            Schema::table('transaction', function (Blueprint $table) {

                // --- 1. Enforce RESTRICT on book_id ---
                try {
                    // Note: Laravel's default drop foreign key naming convention will use the table name, 
                    // which might be 'transaction_book_id_foreign'.
                    $table->dropForeign(['book_id']);
                } catch (\Exception $e) {
                    // Ignore error if key doesn't exist
                }
                $table->foreign('book_id')
                    ->references('id')->on('books')
                    ->onDelete('restrict');

                // --- 2. Enforce RESTRICT on student_id ---
                try {
                    $table->dropForeign(['student_id']);
                } catch (\Exception $e) {
                    // Ignore error if key doesn't exist
                }
                $table->foreign('student_id')
                    ->references('id')->on('students')
                    ->onDelete('restrict');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('transaction')) {
            Schema::table('transaction', function (Blueprint $table) {
                // Revert the keys
                $table->dropForeign(['book_id']);
                $table->dropForeign(['student_id']);
            });
        }
    }
};

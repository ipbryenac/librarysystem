<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            
            // 1. Drop the existing foreign key constraint
            // NOTE: You must know the name of the constraint. 
            // If you used Laravel's naming convention, it's typically 'table_column_foreign'.
            // Assuming your students table has a 'user_id' pointing to 'users' table:
            $table->dropForeign(['user_id']); 

            // 2. Add the new foreign key with ON DELETE RESTRICT (or NO ACTION)
            // This prevents the deletion of the parent 'user' record if a child 'student' record exists.
            $table->foreign('user_id')
                  ->references('id')
                  ->on('users')
                  ->onDelete('restrict'); // <--- CRUCIAL CHANGE HERE
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            // Revert by dropping the restrict key and re-adding the original (or cascade, if that was the default)
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')
                  ->references('id')
                  ->on('users')
                  ->onDelete('cascade'); // Assuming 'cascade' was the original setting
        });
    }
};
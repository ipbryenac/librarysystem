<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Libraries usually hold several physical copies of one title. `copies`
     * is the number owned; availability is computed from the number of
     * currently unreturned loans (see Book::availableCopies()).
     */
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->unsignedSmallInteger('copies')->default(1)->after('author');
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn('copies');
        });
    }
};

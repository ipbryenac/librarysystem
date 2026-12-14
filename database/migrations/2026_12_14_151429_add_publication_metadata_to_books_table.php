<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cataloging metadata captured by an ISBN lookup, plus the nullable ISBN
     * itself: not every volume (local printings, unpublished works) has one.
     */
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->string('isbn')->nullable()->change();
            $table->string('isbn_country')->nullable()->after('isbn');
            $table->string('publisher')->nullable()->after('author');
            $table->unsignedSmallInteger('published_year')->nullable()->after('publisher');
            $table->unsignedSmallInteger('pages')->nullable()->after('published_year');
            $table->string('language', 40)->nullable()->after('pages');
            $table->string('cover_url', 500)->nullable()->after('language');
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn([
                'isbn_country',
                'publisher',
                'published_year',
                'pages',
                'language',
                'cover_url',
            ]);
            $table->string('isbn')->nullable(false)->change();
        });
    }
};

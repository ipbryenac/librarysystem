<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Self-registered students upload a photo/scan of their school ID. The
     * file lives on the private disk; only its metadata is stored here.
     * Library-created accounts default to "verified"; self-registration
     * explicitly starts "pending" until a librarian reviews the document.
     */
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('document_path')->nullable()->after('year_level');
            $table->string('document_name')->nullable()->after('document_path');
            $table->string('document_mime', 100)->nullable()->after('document_name');
            $table->unsignedBigInteger('document_size')->nullable()->after('document_mime');
            $table->string('verification_status')->default('verified')->after('document_size');
            $table->timestamp('verified_at')->nullable()->after('verification_status');
            $table->unsignedBigInteger('verified_by')->nullable()->after('verified_at');
            $table->string('verification_note')->nullable()->after('verified_by');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn([
                'document_path',
                'document_name',
                'document_mime',
                'document_size',
                'verification_status',
                'verified_at',
                'verified_by',
                'verification_note',
            ]);
        });
    }
};

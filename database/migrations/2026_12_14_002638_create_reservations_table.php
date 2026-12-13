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
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->string('res_no')->unique(); // RSV-XXXXXXXX
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            $table->foreignId('book_id')->constrained('books')->onDelete('cascade');
            $table->unsignedTinyInteger('loan_length'); // 7|14|21|255(custom)
            $table->unsignedSmallInteger('custom_days')->nullable(); // when loan_length=255
            $table->dateTime('pickup_at'); // requested pickup date+time
            $table->string('qr_token', 64)->unique(); // for QR/verification URL
            $table->enum('status', ['pending', 'completed', 'cancelled', 'expired'])->default('pending');
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('completed_transaction_id')->nullable()->constrained('transaction')->nullOnDelete();
            $table->dateTime('expires_at'); // pickup_at + 48h
            $table->timestamps();

            $table->index(['student_id', 'status']);
            $table->index(['book_id', 'status']);
            $table->index(['status', 'expires_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};

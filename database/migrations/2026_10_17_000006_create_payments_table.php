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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->enum('metode', ['manual_transfer', 'midtrans']);
            $table->unsignedBigInteger('jumlah');
            $table->string('bukti_path')->nullable();
            $table->enum('status', ['belum_dibayar', 'menunggu_verifikasi', 'lunas', 'ditolak', 'dikembalikan']);
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('verified_at')->nullable();
            $table->text('catatan')->nullable();
            $table->string('order_id', 64)->unique()->nullable();
            $table->string('transaction_id', 64)->nullable();
            $table->string('payment_type', 32)->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->json('raw_response')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};

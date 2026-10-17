<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('kode_booking', 20)->unique();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('field_id')->constrained()->restrictOnDelete();
            $table->date('tanggal');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->unsignedBigInteger('subtotal');
            $table->unsignedBigInteger('diskon')->default(0);
            $table->unsignedBigInteger('total_harga');
            $table->enum('status', [
                'menunggu_pembayaran',
                'menunggu_verifikasi',
                'dikonfirmasi',
                'selesai',
                'ditolak',
                'dibatalkan',
                'kedaluwarsa',
            ])->default('menunggu_pembayaran');
            $table->dateTime('expired_at')->nullable();
            $table->unsignedBigInteger('promo_id')->nullable();
            $table->text('alasan')->nullable();
            $table->enum('sumber', ['online', 'manual'])->default('online');
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();

            $table->index(['field_id', 'tanggal']);
            $table->index('status');
            $table->index('expired_at');
        });

        DB::statement('ALTER TABLE `bookings` ADD CONSTRAINT `bookings_jam_range_check` CHECK (`jam_selesai` > `jam_mulai`)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};

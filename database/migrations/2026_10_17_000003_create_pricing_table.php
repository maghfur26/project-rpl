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
        Schema::create('pricing', function (Blueprint $table) {
            $table->id();
            $table->foreignId('field_id')->constrained()->cascadeOnDelete();
            $table->enum('tipe_hari', ['kerja', 'akhir_pekan']);
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->unsignedInteger('harga_per_jam');
            $table->index(['field_id', 'tipe_hari']);
            $table->timestamps();
        });

        DB::statement('ALTER TABLE `pricing` ADD CONSTRAINT `pricing_jam_range_check` CHECK (`jam_selesai` > `jam_mulai`)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pricing');
    }
};

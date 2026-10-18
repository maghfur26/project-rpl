<?php

namespace Tests\Concurrency;

use App\Domain\Booking\BookingService;
use App\Enums\BookingStatus;
use App\Exceptions\SlotTidakTersediaException;
use App\Models\Booking;
use App\Models\Field;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DoubleBookingTest extends TestCase
{
    use DatabaseMigrations;   // tanpa pembungkus transaksi — kedua koneksi melihat data commit

    public function test_hanya_satu_yang_berhasil_memesan_slot_sama(): void   // TC-03
    {
        $tanggal = now()->addDay()->toDateString();
        $field = Field::factory()->withOperatingHours()->create();
        $penulisA = User::factory()->create();

        config(['database.connections.mysql2' => config('database.connections.mysql')]);
        $kedua = DB::connection('mysql2');

        // Penulis A: pegang lock lapangan + insert booking (belum commit)
        $kedua->beginTransaction();
        try {
            $kedua->table('fields')->where('id', $field->id)->lockForUpdate()->first();
            $kedua->table('bookings')->insert([
                'kode_booking' => 'FB-000000-A1A1',
                'user_id' => $penulisA->id,
                'field_id' => $field->id,
                'tanggal' => $tanggal,
                'jam_mulai' => '10:00',
                'jam_selesai' => '12:00',
                'subtotal' => 200000,
                'diskon' => 0,
                'total_harga' => 200000,
                'status' => BookingStatus::MenungguPembayaran->value,
                'expired_at' => now()->addMinutes(30),
                'sumber' => 'online',
                'created_by' => $penulisA->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Penulis B (koneksi default): menunggu lock → timeout; tidak ada booking tercatat
            DB::statement('SET SESSION innodb_lock_wait_timeout = 2');
            try {
                app(BookingService::class)->buat(User::factory()->create(), $field, $tanggal, '11:00', '13:00');
                $this->fail('penulis B seharusnya kena lock-wait timeout');
            } catch (QueryException $e) {
                $this->assertStringContainsString('Lock wait timeout', $e->getMessage());
            }
            // Booking A belum commit → koneksi default belum melihatnya, dan B gagal total
            $this->assertSame(0, Booking::count(), 'penulis B tidak boleh menyisipkan booking');

            // A commit → B upaya ulang → ditolak domain karena tumpang tindih
            $kedua->commit();
            try {
                app(BookingService::class)->buat(User::factory()->create(), $field, $tanggal, '11:00', '13:00');
                $this->fail('penulis B seharusnya ditolak karena slot sudah terpesan');
            } catch (SlotTidakTersediaException $e) {
                $this->assertSame('Slot sudah tidak tersedia. Silakan pilih jadwal lain.', $e->getMessage());
            }
            $this->assertSame(1, Booking::count(), 'hanya booking penulis A yang ada — TC-03');
        } finally {
            if ($kedua->transactionLevel() > 0) {
                $kedua->rollBack();
            }
        }
    }
}

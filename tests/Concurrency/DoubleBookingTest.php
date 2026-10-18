<?php

namespace Tests\Concurrency;

use App\Domain\Booking\BookingService;
use App\Enums\BookingStatus;
use App\Enums\DayType;
use App\Exceptions\SlotTidakTersediaException;
use App\Models\Booking;
use App\Models\Field;
use App\Models\Pricing;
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
        $this->pasangTarif($field);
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

    public function test_b_menunggu_lock_a_lalu_ditolak_setelah_a_commit(): void   // TC-03 fase decisive
    {
        $tanggal = now()->addDay()->toDateString();
        $field = Field::factory()->withOperatingHours()->create();
        $this->pasangTarif($field);
        $penulisA = User::factory()->create();

        // Anak proses luar (PDO mentah — tanpa warisan koneksi induk) = penulis A:
        // pegang FOR UPDATE baris lapangan, tandai lewat file, insert, tahan sebentar, commit.
        $penanda = sys_get_temp_dir().'/tc03_lock_'.uniqid();
        $proses = proc_open([PHP_BINARY, '-r', $this->skripPenulisA($field->id, $penulisA->id, $tanggal, $penanda)], [], $pipes);
        $this->assertIsResource($proses, 'gagal menjalankan proses penulis A');

        try {
            // Tunggu sampai penulis A benar-benar memegang lock sebelum penulis B mencoba
            $batas = microtime(true) + 5;
            while (! file_exists($penanda)) {
                if (microtime(true) > $batas) {
                    $this->fail('penulis A tidak memegang lock dalam waktu singkat');
                }
                usleep(20_000);
            }

            // Penulis B: menunggu FOR UPDATE sampai anak commit (timeout > jeda anak)
            DB::statement('SET SESSION innodb_lock_wait_timeout = 8');
            try {
                app(BookingService::class)->buat(User::factory()->create(), $field, $tanggal, '11:00', '13:00');
                $this->fail('penulis B seharusnya ditolak karena slot sudah terpesan');
            } catch (SlotTidakTersediaException $e) {
                $this->assertSame('Slot sudah tidak tersedia. Silakan pilih jadwal lain.', $e->getMessage());
            }
            $this->assertSame(1, Booking::count(), 'hanya booking penulis A yang ada — B menunggu lock lalu ditolak cek overlap');
        } finally {
            proc_close($proses);   // menunggu penulis A selesai (commit) lalu membersihkan
            @unlink($penanda);
        }
    }

    private function skripPenulisA(int $fieldId, int $userId, string $tanggal, string $penanda): string
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            config('database.connections.mysql.host'),
            config('database.connections.mysql.port'),
            config('database.connections.mysql.database'),
        );

        $insert = 'INSERT INTO bookings (kode_booking, user_id, field_id, tanggal, jam_mulai, jam_selesai, subtotal, diskon, total_harga, status, expired_at, sumber, created_by, created_at, updated_at) VALUES ('
            ."'FB-000000-A1A1', {$userId}, {$fieldId}, '{$tanggal}', '10:00', '12:00', 200000, 0, 200000, 'menunggu_pembayaran', '"
            .now()->addMinutes(30)->format('Y-m-d H:i:s')."', 'online', {$userId}, NOW(), NOW())";

        return sprintf(
            '$pdo = new PDO(%s, %s, %s); $pdo->beginTransaction(); $pdo->query(%s); file_put_contents(%s, "1"); $pdo->exec(%s); usleep(1500000); $pdo->commit(); @unlink(%s);',
            var_export($dsn, true),
            var_export((string) config('database.connections.mysql.username'), true),
            var_export((string) config('database.connections.mysql.password'), true),
            var_export("SELECT id FROM fields WHERE id = {$fieldId} FOR UPDATE", true),
            var_export($penanda, true),
            var_export($insert, true),
            var_export($penanda, true),
        );
    }

    private function pasangTarif(Field $field): void
    {
        Pricing::factory()->for($field)->create(['tipe_hari' => DayType::Kerja, 'jam_mulai' => '08:00', 'jam_selesai' => '22:00', 'harga_per_jam' => 150000]);
        Pricing::factory()->for($field)->create(['tipe_hari' => DayType::AkhirPekan, 'jam_mulai' => '08:00', 'jam_selesai' => '22:00', 'harga_per_jam' => 200000]);
    }
}

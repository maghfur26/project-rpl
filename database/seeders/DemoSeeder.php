<?php

namespace Database\Seeders;

use App\Domain\Pricing\PricingCalculator;
use App\Enums\AktifStatus;
use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\DayType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Field;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    /**
     * Seed the demo data used for presentations (spec §14).
     */
    public function run(): void
    {
        $budi = $this->pelanggan('Budi Santoso', 'budi@futsalbook.test', '081234567801');
        $siti = $this->pelanggan('Siti Aminah', 'siti@futsalbook.test', '081234567802');

        if (Field::query()->exists()) {
            return;
        }

        $lapangan = [
            ['nama' => 'Lapangan 1', 'jenis_lantai' => 'rumput sintetis', 'deskripsi' => 'Lapangan indoor dengan rumput sintetis standar FIFA.'],
            ['nama' => 'Lapangan 2', 'jenis_lantai' => 'vinyl', 'deskripsi' => 'Lapangan semi-outdoor dengan lantai vinyl anti-licin.'],
            ['nama' => 'Lapangan 3', 'jenis_lantai' => 'sintetis', 'deskripsi' => 'Lapangan indoor ber-AC untuk pertandingan malam.'],
        ];

        $fields = collect($lapangan)->map(function (array $data): Field {
            $field = Field::forceCreate($data + ['foto' => null, 'status' => AktifStatus::Aktif]);

            foreach (range(1, 7) as $hari) {
                $field->operatingHours()->create([
                    'hari' => $hari,
                    'jam_buka' => '08:00',
                    'jam_tutup' => '23:00',
                ]);
            }

            $this->tarif($field);

            return $field;
        });

        $this->bookingDemo($fields->all(), [$budi, $siti]);

        ActivityLog::record($budi->id, 'booking.dibuat', ['kode_booking' => 'FB-DEMO-0001', 'field_id' => $fields[0]->id]);
        ActivityLog::record($budi->id, 'booking.status', ['dari' => 'menunggu_pembayaran', 'ke' => 'dikonfirmasi', 'aktor' => 'admin']);
        ActivityLog::record($siti->id, 'booking.dibatalkan', ['alasan' => 'Dibatalkan oleh pelanggan.']);
    }

    private function pelanggan(string $nama, string $email, string $noHp): User
    {
        $user = User::query()->where('email', $email)->first();

        if ($user instanceof User) {
            return $user;
        }

        return User::forceCreate([
            'nama' => $nama,
            'email' => $email,
            'no_hp' => $noHp,
            'password' => 'password',
            'role' => Role::Pelanggan,
            'status' => AktifStatus::Aktif,
        ]);
    }

    private function tarif(Field $field): void
    {
        $baris = [
            [DayType::Kerja, '08:00', '18:00', 100000],
            [DayType::Kerja, '18:00', '23:00', 150000],
            [DayType::AkhirPekan, '08:00', '18:00', 150000],
            [DayType::AkhirPekan, '18:00', '23:00', 200000],
        ];

        foreach ($baris as [$tipe, $mulai, $selesai, $harga]) {
            $field->pricing()->create([
                'tipe_hari' => $tipe,
                'jam_mulai' => $mulai,
                'jam_selesai' => $selesai,
                'harga_per_jam' => $harga,
            ]);
        }
    }

    /**
     * @param  array<int, Field>  $fields
     * @param  array<int, User>  $users
     */
    private function bookingDemo(array $fields, array $users): void
    {
        /** @var array<int, array{BookingStatus, PaymentStatus, string, string, string|null, string|null}> $skenario */
        $skenario = [
            [BookingStatus::MenungguPembayaran, PaymentStatus::BelumDibayar, '08:00', '09:00', null, null],
            [BookingStatus::MenungguVerifikasi, PaymentStatus::MenungguVerifikasi, '09:00', '10:00', 'bukti/demo.png', null],
            [BookingStatus::Dikonfirmasi, PaymentStatus::Lunas, '10:00', '11:00', null, null],
            [BookingStatus::Selesai, PaymentStatus::Lunas, '11:00', '12:00', null, null],
            [BookingStatus::Ditolak, PaymentStatus::Ditolak, '13:00', '14:00', null, 'Bukti transfer tidak sesuai dengan nominal.'],
            [BookingStatus::Dibatalkan, PaymentStatus::BelumDibayar, '14:00', '15:00', null, 'Dibatalkan oleh pelanggan.'],
            [BookingStatus::Kedaluwarsa, PaymentStatus::BelumDibayar, '15:00', '16:00', null, 'Batas waktu pembayaran terlewat.'],
        ];

        foreach ($skenario as $index => [$status, $statusBayar, $mulai, $selesai, $bukti, $alasan]) {
            $field = $fields[$index % count($fields)];
            $user = $users[$index % count($users)];
            $tanggal = now()->addDays($index + 1)->toDateString();
            $total = (new PricingCalculator($field, $tanggal))->total($mulai, $selesai);

            $booking = Booking::forceCreate([
                'kode_booking' => 'FB-'.now()->addDays($index + 1)->format('ymd').'-'.Str::upper(Str::random(4)),
                'user_id' => $user->id,
                'field_id' => $field->id,
                'tanggal' => $tanggal,
                'jam_mulai' => $mulai,
                'jam_selesai' => $selesai,
                'subtotal' => $total,
                'diskon' => 0,
                'total_harga' => $total,
                'status' => $status,
                'expired_at' => match ($status) {
                    BookingStatus::MenungguPembayaran => now()->addMinutes(30),
                    BookingStatus::Kedaluwarsa => now()->subMinutes(5),
                    default => null,
                },
                'promo_id' => null,
                'alasan' => $alasan,
                'sumber' => BookingSource::Online,
                'created_by' => $user->id,
            ]);

            if ($bukti !== null) {
                Storage::disk('local')->put($bukti, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
            }

            $booking->payments()->create([
                'metode' => PaymentMethod::ManualTransfer,
                'jumlah' => $total,
                'bukti_path' => $bukti,
                'status' => $statusBayar,
                'verified_by' => null,
                'verified_at' => $statusBayar === PaymentStatus::Lunas ? now() : null,
                'catatan' => $statusBayar === PaymentStatus::Ditolak ? $alasan : null,
            ]);
        }
    }
}

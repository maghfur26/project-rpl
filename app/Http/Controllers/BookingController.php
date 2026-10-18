<?php

namespace App\Http\Controllers;

use App\Domain\Booking\BookingService;
use App\Domain\Booking\SlotGrid;
use App\Domain\Pricing\PricingCalculator;
use App\Enums\AktifStatus;
use App\Exceptions\SlotTidakTersediaException;
use App\Exceptions\TarifTidakDitemukanException;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Field;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function create(): View
    {
        $field = Field::where('status', AktifStatus::Aktif)
            ->findOrFail(request()->route('field'));

        $tanggal = request()->query('tanggal');
        if (! is_string($tanggal) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $tanggal = now()->toDateString();
        }

        $slots = SlotGrid::forField($field, $tanggal);

        $jamMulai = request()->query('jam_mulai');
        $jamSelesai = request()->query('jam_selesai');
        $pilihan = null;
        $total = null;

        if (is_string($jamMulai) && preg_match('/^\d{2}:\d{2}$/', $jamMulai)
            && is_string($jamSelesai) && preg_match('/^\d{2}:\d{2}$/', $jamSelesai)) {
            $cocok = collect($slots)->first(
                fn ($slot): bool => $slot->jamMulai === $jamMulai && $slot->jamSelesai === $jamSelesai && $slot->bisaDipilih
            );

            if ($cocok !== null) {
                try {
                    $total = (new PricingCalculator($field, $tanggal))->total($jamMulai, $jamSelesai);
                    $pilihan = $cocok;
                } catch (TarifTidakDitemukanException) {
                    $pilihan = null;
                    $total = null;
                }
            }
        }

        return view('pelanggan.booking-create', [
            'field' => $field,
            'tanggal' => $tanggal,
            'slots' => $slots,
            'pilihan' => $pilihan,
            'total' => $total,
        ]);
    }

    public function store(StoreBookingRequest $request): RedirectResponse
    {
        $field = Field::findOrFail($request->integer('field_id'));
        $tanggal = (string) $request->input('tanggal');
        $jamMulai = (string) $request->input('jam_mulai');
        $jamSelesai = (string) $request->input('jam_selesai');

        try {
            $booking = app(BookingService::class)->buat($request->user(), $field, $tanggal, $jamMulai, $jamSelesai);
        } catch (SlotTidakTersediaException $e) {
            throw ValidationException::withMessages([
                'jam_mulai' => $e->getMessage(),
            ]);
        }

        $request->session()->flash(
            'sukses',
            "Booking {$booking->kode_booking} dibuat. Selesaikan pembayaran sebelum {$booking->expired_at->format('d/m/Y H:i')}."
        );

        return redirect()->route('pembayaran.show', $booking);
    }
}

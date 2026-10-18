<?php

namespace App\Http\Requests;

use App\Enums\AktifStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookingRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'field_id' => ['required', 'integer', Rule::exists('fields', 'id')->where('status', AktifStatus::Aktif->value)],
            'tanggal' => ['required', 'date', 'after_or_equal:today', 'before_or_equal:+30 days'],
            'jam_mulai' => ['required', 'string', 'regex:/^\d{2}:\d{2}$/'],
            'jam_selesai' => ['required', 'string', 'regex:/^\d{2}:\d{2}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'field_id.required' => 'Lapangan wajib dipilih.',
            'field_id.integer' => 'Lapangan tidak valid.',
            'field_id.exists' => 'Lapangan tidak ditemukan atau tidak aktif.',
            'tanggal.required' => 'Tanggal wajib diisi.',
            'tanggal.date' => 'Tanggal tidak valid.',
            'tanggal.after_or_equal' => 'Tanggal tidak boleh sebelum hari ini.',
            'tanggal.before_or_equal' => 'Booking maksimal 30 hari ke depan.',
            'jam_mulai.required' => 'Jam mulai wajib diisi.',
            'jam_mulai.regex' => 'Format jam mulai harus HH:MM.',
            'jam_selesai.required' => 'Jam selesai wajib diisi.',
            'jam_selesai.regex' => 'Format jam selesai harus HH:MM.',
        ];
    }
}

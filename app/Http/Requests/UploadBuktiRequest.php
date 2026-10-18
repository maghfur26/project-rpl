<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadBuktiRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'bukti' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'bukti.required' => 'Bukti pembayaran wajib diunggah.',
            'bukti.file' => 'Bukti pembayaran harus berupa file.',
            'bukti.mimes' => 'Bukti pembayaran harus berupa gambar JPG, PNG, atau PDF.',
            'bukti.max' => 'Ukuran bukti pembayaran maksimal 2 MB.',
        ];
    }
}

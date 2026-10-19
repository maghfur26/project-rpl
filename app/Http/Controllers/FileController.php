<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileController extends Controller
{
    public function bukti(Payment $payment): StreamedResponse
    {
        abort_unless($payment->bukti_path !== null, 404);

        $this->authorize('view', $payment->booking);

        return Storage::disk('local')->response($payment->bukti_path, 'bukti-'.$payment->id, ['inline' => true]);
    }
}

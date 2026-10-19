<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Uji Webhook Midtrans (Fake) — FutsalBook</title>
    <style>
        body { font-family: ui-sans-serif, system-ui, sans-serif; background: #f3f4f6; color: #111827; margin: 0; }
        main { max-width: 40rem; margin: 3rem auto; padding: 1.5rem; background: #fff; border-radius: .5rem; box-shadow: 0 1px 3px rgb(0 0 0 / .1); }
        h1 { font-size: 1.25rem; margin: 0 0 .5rem; }
        p { margin: .25rem 0; color: #374151; font-size: .875rem; }
        form { display: inline-block; margin: 1rem .5rem 0 0; }
        button { padding: .5rem 1rem; border: 0; border-radius: .375rem; background: #2563eb; color: #fff; font-size: .875rem; cursor: pointer; }
        button:hover { background: #1d4ed8; }
        .peringatan { margin-top: 1rem; padding: .5rem .75rem; background: #fef3c7; color: #92400e; border-radius: .375rem; font-size: .8125rem; }
    </style>
</head>
<body>
    <main>
        <h1>Uji Webhook Midtrans (Mode Fake)</h1>
        <p>Order ID: <strong>{{ $payment->order_id }}</strong></p>
        <p>Nominal: <strong>Rp{{ number_format($payment->jumlah, 0, ',', '.') }}</strong></p>
        <p>Status pembayaran saat ini: <strong>{{ $payment->status->value }}</strong></p>

        @foreach ($opsi as $o)
            <form method="POST" action="{{ route('midtrans.callback') }}">
                @csrf
                <input type="hidden" name="order_id" value="{{ $payment->order_id }}">
                <input type="hidden" name="status_code" value="200">
                <input type="hidden" name="gross_amount" value="{{ $payment->jumlah }}">
                <input type="hidden" name="transaction_status" value="{{ $o['status'] }}">
                <input type="hidden" name="signature_key" value="{{ $tandaTangan }}">
                <button type="submit">{{ $o['label'] }}</button>
            </form>
        @endforeach

        <p class="peringatan">Halaman ini hanya untuk pengembangan dan hanya aktif saat <code>MIDTRANS_SERVER_KEY</code> kosong (mode fake).</p>
    </main>
</body>
</html>

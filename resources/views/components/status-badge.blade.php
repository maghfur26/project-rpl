@props(['status'])

@php
    $value = $status instanceof \BackedEnum ? $status->value : (string) $status;

    $map = [
        'menunggu_pembayaran' => ['Menunggu Pembayaran', 'bg-amber-50 text-amber-700 ring-amber-200'],
        'menunggu_verifikasi' => ['Menunggu Verifikasi', 'bg-sky-50 text-sky-700 ring-sky-200'],
        'dikonfirmasi' => ['Dikonfirmasi', 'bg-emerald-50 text-emerald-700 ring-emerald-200'],
        'selesai' => ['Selesai', 'bg-slate-100 text-slate-700 ring-slate-200'],
        'ditolak' => ['Ditolak', 'bg-rose-50 text-rose-700 ring-rose-200'],
        'dibatalkan' => ['Dibatalkan', 'bg-slate-100 text-slate-600 ring-slate-200'],
        'kedaluwarsa' => ['Kedaluwarsa', 'bg-slate-100 text-slate-500 ring-slate-200'],
        'belum_dibayar' => ['Belum Dibayar', 'bg-amber-50 text-amber-700 ring-amber-200'],
        'lunas' => ['Lunas', 'bg-emerald-50 text-emerald-700 ring-emerald-200'],
        'dikembalikan' => ['Dikembalikan', 'bg-sky-50 text-sky-700 ring-sky-200'],
        'tersedia' => ['Tersedia', 'bg-emerald-50 text-emerald-700 ring-emerald-200'],
        'ditahan' => ['Ditahan', 'bg-amber-50 text-amber-700 ring-amber-200'],
        'terpesan' => ['Terpesan', 'bg-slate-100 text-slate-600 ring-slate-200'],
        'diblokir' => ['Diblokir', 'bg-rose-50 text-rose-700 ring-rose-200'],
        'aktif' => ['Aktif', 'bg-emerald-50 text-emerald-700 ring-emerald-200'],
        'nonaktif' => ['Nonaktif', 'bg-slate-100 text-slate-600 ring-slate-200'],
    ];

    [$label, $classes] = $map[$value] ?? [ucfirst(str_replace('_', ' ', $value)), 'bg-slate-100 text-slate-600 ring-slate-200'];
@endphp

<span {{ $attributes->merge(['class' => "badge ring-1 {$classes}"]) }}>{{ $label }}</span>

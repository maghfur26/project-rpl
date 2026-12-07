<x-admin-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-600">Lapangan</p>
            <h2 class="mt-1 font-display text-3xl tracking-wide text-slate-900 sm:text-4xl">{{ __('Edit Lapangan') }}</h2>
            <p class="mt-2 text-slate-600">Perbarui informasi {{ $field->nama }}.</p>
        </div>
    </x-slot>

    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:px-8">
        <form method="POST" action="{{ route('admin.lapangan.update', $field) }}" enctype="multipart/form-data" class="card p-6 sm:p-8">
            @csrf
            @method('PUT')
            @include('admin.lapangan._form', ['submitLabel' => __('Simpan Perubahan')])
        </form>
    </div>
</x-admin-layout>

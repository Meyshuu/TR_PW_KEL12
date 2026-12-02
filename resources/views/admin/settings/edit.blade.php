@extends('layouts.app')

@section('title', 'Pengaturan Toko | Manik Manik')
@section('meta-description', 'Atur nomor WhatsApp toko Manik Manik.')

@section('content')
    <section class="mx-auto max-w-2xl px-5 py-10 sm:px-8 sm:py-14" aria-labelledby="settings-title">
        <a class="text-sm font-medium text-earth-dark underline underline-offset-4" href="{{ route('admin.dashboard') }}">Kembali ke panel admin</a>
        <h1 class="mt-4 text-3xl font-semibold tracking-tight text-ink" id="settings-title">Pengaturan toko</h1>
        <p class="mt-3 text-sm leading-6 text-muted">Nomor ini ditampilkan kepada pembeli setelah checkout dan digunakan untuk tautan WhatsApp.</p>
        @if (session('status'))
            <p class="mt-5 rounded-xl border border-line bg-sand px-4 py-3 text-sm text-earth-dark" role="status">{{ session('status') }}</p>
        @endif
        <form class="mt-8 space-y-5 rounded-2xl border border-line bg-paper p-5 sm:p-6" method="POST" action="{{ route('admin.settings.update') }}">
            @csrf
            @method('PUT')
            <div>
                <label class="mb-2 block text-sm font-medium text-ink" for="whatsapp_number">Nomor WhatsApp toko</label>
                <input class="min-h-12 w-full rounded-lg border border-line bg-paper px-4 text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus" id="whatsapp_number" name="whatsapp_number" type="tel" inputmode="tel" value="{{ old('whatsapp_number', $whatsappNumber) }}" maxlength="30" aria-describedby="whatsapp-help" required>
                <p class="mt-2 text-sm text-muted" id="whatsapp-help">Masukkan kode negara, misalnya +62 812-3456-7890.</p>
                @error('whatsapp_number')<p class="mt-2 text-sm text-clay" role="alert">{{ $message }}</p>@enderror
            </div>
            <button class="inline-flex min-h-12 w-full items-center justify-center rounded-full bg-earth-dark px-6 text-sm font-semibold text-white hover:bg-earth focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus sm:w-auto" type="submit">Simpan nomor WhatsApp</button>
        </form>
    </section>
@endsection

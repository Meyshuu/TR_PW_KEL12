@extends('layouts.app')

@section('title', 'Form Pre-order | Manik Manik')
@section('meta-description', 'Kirim permintaan produk custom dan admin akan mengonfirmasi harga melalui WhatsApp.')

@section('content')
    <section class="mx-auto max-w-4xl px-5 py-10 sm:px-8 sm:py-14 lg:px-12" aria-labelledby="preorder-title">
        <div class="mb-8">
            <p class="mb-2 text-sm font-semibold uppercase tracking-[0.16em] text-earth-dark">Dibuat sesuai pesanan</p>
            <h1 class="text-3xl font-semibold tracking-tight text-ink sm:text-4xl" id="preorder-title">Informasi pre-order</h1>
            <p class="mt-3 max-w-2xl text-sm leading-6 text-muted">Isi detail desain dan kontak Anda. Admin akan meninjau permintaan dan mengonfirmasi harga melalui WhatsApp.</p>
        </div>

        @if ($errors->any())
            <div class="mb-6 rounded-xl border border-rose bg-rose-soft px-4 py-3 text-sm text-earth-dark" role="alert">
                <p class="font-semibold">Permintaan belum dapat dikirim.</p>
                <ul class="mt-2 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="rounded-2xl border border-line bg-paper p-5 sm:p-6">
            <h2 class="font-semibold text-ink">Ringkasan permintaan</h2>
            <p class="mt-3 text-sm text-muted">Produk Custom</p>
            <p class="mt-2 text-sm leading-6 text-muted">Harga akan dikonfirmasi admin setelah melihat detail desain dan foto referensi.</p>
        </div>

        @auth
            @php
                $oldUnits = old('preorder_units.custom', [1 => []]);
                $oldUnits = is_array($oldUnits) ? $oldUnits : [1 => []];
                $unitNumbers = $oldUnits !== [] ? array_keys($oldUnits) : [1];
            @endphp

            <form class="mt-6 space-y-5 rounded-2xl border border-line bg-paper p-5 sm:p-6" method="POST" enctype="multipart/form-data" action="{{ route('preorders.store') }}" data-max-preorder-units="{{ $maxPreorderUnits }}">
                @csrf
                @if ($maxPreorderUnits === 0)
                    <p class="text-sm text-clay" role="alert">Unggah foto pre-order tidak tersedia saat ini. Silakan hubungi penjual.</p>
                @else
                    <p class="text-sm text-muted" role="status" aria-live="polite">
                        Unit pre-order: <span data-total-preorder-count>{{ count($unitNumbers) }}</span> dari {{ $maxPreorderUnits }} unit per permintaan (batas unggahan foto).
                    </p>
                @endif

                @include('preorders._unit-fields', [
                    'groupKey' => 'custom',
                    'title' => 'Produk Custom',
                    'oldUnits' => $oldUnits,
                    'unitNumbers' => $unitNumbers,
                ])

                <div>
                    <label class="mb-2 block text-sm font-medium text-ink" for="customer_name">Nama</label>
                    <input class="min-h-12 w-full rounded-lg border border-line bg-paper px-4 text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus" id="customer_name" name="customer_name" type="text" autocomplete="name" value="{{ old('customer_name') }}" maxlength="255" required>
                </div>
                <div>
                    <label class="mb-2 block text-sm font-medium text-ink" for="whatsapp">Nomor WhatsApp</label>
                    <input class="min-h-12 w-full rounded-lg border border-line bg-paper px-4 text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus" id="whatsapp" name="whatsapp" type="tel" autocomplete="tel" inputmode="tel" value="{{ old('whatsapp') }}" maxlength="30" aria-describedby="whatsapp-help" required>
                    <p class="mt-2 text-sm text-muted" id="whatsapp-help">Gunakan nomor yang aktif agar admin dapat menghubungi Anda untuk konfirmasi harga.</p>
                </div>
                <div>
                    <label class="mb-2 block text-sm font-medium text-ink" for="address">Alamat pengiriman</label>
                    <textarea class="min-h-28 w-full rounded-lg border border-line bg-paper px-4 py-3 text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus" id="address" name="address" autocomplete="street-address" maxlength="2000" rows="4" required>{{ old('address') }}</textarea>
                </div>
                <div>
                    <label class="mb-2 block text-sm font-medium text-ink" for="note">Catatan (opsional)</label>
                    <textarea class="min-h-24 w-full rounded-lg border border-line bg-paper px-4 py-3 text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus" id="note" name="note" maxlength="2000" rows="3">{{ old('note') }}</textarea>
                </div>
                <button class="inline-flex min-h-12 w-full cursor-pointer items-center justify-center rounded-full bg-earth-dark px-6 text-sm font-semibold text-white transition-colors duration-200 hover:bg-earth focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus sm:w-auto" type="submit">
                    Kirim permintaan pre-order
                </button>
            </form>
        @else
            <div class="mt-6 rounded-2xl border border-line bg-paper p-5 sm:p-6">
                <p class="text-sm leading-6 text-muted">Masuk atau daftar untuk mengirim permintaan pre-order.</p>
                <div class="mt-4 flex flex-wrap gap-3">
                    <a class="inline-flex min-h-12 items-center justify-center rounded-full bg-earth-dark px-5 text-sm font-semibold text-white hover:bg-earth focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" href="{{ route('login') }}">Masuk</a>
                    <a class="inline-flex min-h-12 items-center justify-center rounded-full border border-line px-5 text-sm font-semibold text-earth-dark hover:bg-sand focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" href="{{ route('register') }}">Daftar</a>
                </div>
            </div>
        @endauth
    </section>
@endsection

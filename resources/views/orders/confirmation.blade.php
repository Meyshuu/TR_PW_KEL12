@extends('layouts.app')

@section('title', 'Konfirmasi pesanan | Manik Manik')
@section('meta-description', 'Pesanan Manik Manik menunggu konfirmasi penjual.')

@section('content')
    <section class="mx-auto max-w-2xl px-5 py-12 sm:px-8 sm:py-16 lg:px-12" aria-labelledby="confirmation-title">
        <div class="rounded-3xl border border-line bg-paper p-6 sm:p-10">
            <p class="text-sm font-semibold uppercase tracking-wide text-earth-dark">Pesanan diterima</p>
            <h1 class="mt-3 text-3xl font-semibold tracking-tight text-ink sm:text-4xl" id="confirmation-title">Menunggu konfirmasi</h1>
            @if ($order->subtotal === null)
                <p class="mt-4 text-sm leading-6 text-muted">Admin akan menghubungi Anda melalui WhatsApp untuk mengonfirmasi harga.</p>
            @else
                <p class="mt-4 text-sm leading-6 text-muted">Simpan nomor pesanan ini. Anda dapat menghubungi toko melalui WhatsApp untuk menanyakan konfirmasi dan pengiriman.</p>
            @endif

            <dl class="mt-8 space-y-5 border-t border-line pt-6">
                <div>
                    <dt class="text-sm text-muted">Nomor pesanan</dt>
                    <dd class="mt-1 break-all font-semibold tracking-wide text-ink">{{ $order->order_number }}</dd>
                </div>
                @if ($order->subtotal === null)
                    <div>
                        <dt class="text-sm text-muted">Harga</dt>
                        <dd class="mt-1 text-xl font-semibold text-earth-dark">Menunggu konfirmasi harga</dd>
                    </div>
                @else
                    <div>
                        <dt class="text-sm text-muted">Subtotal</dt>
                        <dd class="mt-1 text-xl font-semibold text-ink">Rp {{ number_format((float) $order->subtotal, 2, ',', '.') }}</dd>
                    </div>
                @endif
                <div>
                    <dt class="text-sm text-muted">Status</dt>
                    <dd class="mt-1 font-semibold text-earth-dark">menunggu konfirmasi</dd>
                </div>
            </dl>

            @if ($order->subtotal !== null)
                <p class="mt-6 text-sm leading-6 text-muted">Biaya pengiriman belum termasuk dalam subtotal.</p>
            @endif
            @if ($whatsappNumber && $whatsappUrl)
                <div class="mt-6 rounded-xl border border-line bg-sand p-4">
                    <p class="text-sm text-muted">WhatsApp toko</p>
                    <p class="mt-1 font-semibold text-ink">{{ $whatsappNumber }}</p>
                    <a class="mt-4 inline-flex min-h-12 items-center justify-center rounded-full bg-earth-dark px-5 text-sm font-semibold text-white hover:bg-earth focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer">
                        Hubungi toko via WhatsApp
                    </a>
                </div>
            @endif
            <a class="mt-8 inline-flex min-h-12 w-full cursor-pointer items-center justify-center rounded-full border border-line px-6 text-sm font-semibold text-earth-dark transition-colors duration-200 hover:bg-sand focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus sm:w-auto" href="{{ route('products.index') }}">
                Kembali ke koleksi
            </a>
        </div>
    </section>
@endsection

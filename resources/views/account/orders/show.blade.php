@extends('layouts.app')

@section('title', 'Detail Pesanan | Manik Manik')
@section('meta-description', 'Lihat detail dan status pesanan Anda.')

@section('content')
    <section class="mx-auto max-w-3xl px-5 py-10 sm:px-8 sm:py-14 lg:px-12" aria-labelledby="order-title">
        <a class="inline-flex min-h-11 items-center text-sm font-medium text-earth-dark underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" href="{{ route('account.orders.index') }}">Kembali ke pesanan saya</a>
        <h1 class="mt-5 text-3xl font-semibold tracking-tight text-ink sm:text-4xl" id="order-title">Pesanan {{ $order->order_number }}</h1>
        <p class="mt-3 text-sm text-muted">Status: {{ str_replace('_', ' ', $order->status) }}</p>

        <div class="mt-8 rounded-2xl border border-line bg-paper p-5 sm:p-6">
            <h2 class="font-semibold text-ink">Ringkasan item</h2>
            <ul class="mt-4 divide-y divide-line">
                @foreach ($order->items as $item)
                    <li class="py-3 text-sm">
                        <div class="flex items-start justify-between gap-4">
                            <span class="text-muted">{{ $item->product_name }} × {{ $item->quantity }}</span>
                            @if ($item->unit_price === null)
                                <span class="shrink-0 font-medium text-earth-dark">Menunggu konfirmasi harga</span>
                            @else
                                <span class="shrink-0 font-medium text-ink">Rp {{ number_format((float) $item->unit_price * $item->quantity, 2, ',', '.') }}</span>
                            @endif
                        </div>
                        @foreach ($item->customizations as $customization)
                            <div class="mt-3 rounded-xl bg-sand p-4">
                                <p class="font-medium text-ink">Detail unit {{ $customization->unit_number }}</p>
                                <p class="mt-2 whitespace-pre-line leading-6 text-muted">{{ $customization->description }}</p>
                                <a class="mt-3 inline-flex min-h-11 items-center font-semibold text-earth-dark underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" href="{{ route('order-customizations.photo', $customization) }}">Lihat foto referensi</a>
                            </div>
                        @endforeach
                    </li>
                @endforeach
            </ul>
            <div class="mt-2 flex items-center justify-between gap-4 border-t border-line pt-4 font-semibold text-ink">
                <h2>{{ $order->subtotal === null ? 'Harga' : 'Subtotal' }}</h2>
                @if ($order->subtotal === null)
                    <p class="text-earth-dark">Menunggu konfirmasi harga</p>
                @else
                    <p>Rp {{ number_format((float) $order->subtotal, 2, ',', '.') }}</p>
                @endif
            </div>
        </div>
    </section>
@endsection

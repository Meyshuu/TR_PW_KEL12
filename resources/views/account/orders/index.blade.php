@extends('layouts.app')

@section('title', 'Pesanan Saya | Manik Manik')
@section('meta-description', 'Lihat daftar pesanan yang terhubung ke akun Anda.')

@section('content')
    <section class="mx-auto max-w-4xl px-5 py-10 sm:px-8 sm:py-14 lg:px-12" aria-labelledby="orders-title">
        <h1 class="text-3xl font-semibold tracking-tight text-ink sm:text-4xl" id="orders-title">Pesanan saya</h1>

        @if ($orders->isEmpty())
            <div class="mt-8 rounded-3xl border border-line bg-paper px-6 py-10 text-center sm:px-10">
                <p class="text-lg font-medium text-ink">Belum ada pesanan di akun ini.</p>
                <a class="mt-5 inline-flex min-h-12 cursor-pointer items-center justify-center rounded-full bg-earth-dark px-6 text-sm font-semibold text-white hover:bg-earth focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" href="{{ route('products.index') }}">Jelajahi koleksi</a>
            </div>
        @else
            <div class="mt-8 space-y-4">
                @foreach ($orders as $order)
                    <article class="rounded-2xl border border-line bg-paper p-5 sm:p-6">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <h2 class="font-semibold text-ink">Pesanan {{ $order->order_number }}</h2>
                                <p class="mt-2 text-sm text-muted">{{ $order->items->sum('quantity') }} unit · {{ str_replace('_', ' ', $order->status) }}</p>
                            </div>
                            @if ($order->subtotal === null)
                                <p class="font-semibold text-earth-dark">Menunggu konfirmasi harga</p>
                            @else
                                <p class="font-semibold text-ink">Rp {{ number_format((float) $order->subtotal, 2, ',', '.') }}</p>
                            @endif
                        </div>
                        <a class="mt-4 inline-flex min-h-11 items-center text-sm font-semibold text-earth-dark underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" href="{{ route('account.orders.show', $order) }}">Lihat detail pesanan</a>
                    </article>
                @endforeach
            </div>
            <div class="mt-6">{{ $orders->links() }}</div>
        @endif
    </section>
@endsection

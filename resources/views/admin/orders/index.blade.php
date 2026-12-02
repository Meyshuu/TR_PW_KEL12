@extends('layouts.app')

@section('title', 'Kelola Pesanan | Manik Manik')
@section('meta-description', 'Tinjau dan proses pesanan pelanggan.')

@section('content')
    <section class="mx-auto max-w-7xl px-5 py-10 sm:px-8 sm:py-14 lg:px-12" aria-labelledby="orders-title">
        <a class="text-sm font-medium text-earth-dark underline underline-offset-4" href="{{ route('admin.dashboard') }}">Panel admin</a>
        <h1 class="mt-4 text-3xl font-semibold tracking-tight text-ink sm:text-4xl" id="orders-title">Kelola pesanan</h1>
        <div class="mt-8 space-y-3">
            @forelse ($orders as $order)
                <article class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-line bg-paper p-5">
                    <div>
                        <h2 class="font-semibold text-ink">{{ $order->order_number }}</h2>
                        <p class="mt-1 text-sm text-muted">{{ $order->customer_name }} · {{ str_replace('_', ' ', $order->status) }} · {{ $order->items->sum('quantity') }} unit</p>
                    </div>
                    <a class="inline-flex min-h-11 items-center rounded-full border border-line px-4 text-sm font-semibold text-earth-dark hover:bg-sand focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" href="{{ route('admin.orders.show', $order) }}">Lihat pesanan</a>
                </article>
            @empty
                <p class="rounded-2xl border border-line bg-paper p-6 text-muted">Belum ada pesanan.</p>
            @endforelse
        </div>
        <div class="mt-6">{{ $orders->links() }}</div>
    </section>
@endsection

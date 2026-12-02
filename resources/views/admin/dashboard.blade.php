@extends('layouts.app')

@section('title', 'Panel Admin | Manik Manik')
@section('meta-description', 'Kelola katalog, pesanan, dan pengaturan toko Manik Manik.')

@section('content')
    <section class="mx-auto max-w-7xl px-5 py-10 sm:px-8 sm:py-14 lg:px-12" aria-labelledby="admin-title">
        <h1 class="text-3xl font-semibold tracking-tight text-ink sm:text-4xl" id="admin-title">Panel admin</h1>
        <p class="mt-3 text-sm leading-6 text-muted">Kelola produk, pesanan, dan informasi toko.</p>

        @if (! $whatsappNumber)
            <p class="mt-6 rounded-xl border border-rose bg-rose-soft px-4 py-3 text-sm text-earth-dark" role="status">
                Nomor WhatsApp toko belum diatur.
                <a class="font-semibold underline underline-offset-4" href="{{ route('admin.settings.edit') }}">Atur nomor WhatsApp toko</a>
            </p>
        @endif

        <div class="mt-8 grid gap-4 sm:grid-cols-3">
            <article class="rounded-2xl border border-line bg-paper p-5">
                <h2 class="text-sm text-muted">Semua produk</h2>
                <p class="mt-2 text-3xl font-semibold text-ink">{{ $productCount }}</p>
            </article>
            <article class="rounded-2xl border border-line bg-paper p-5">
                <h2 class="text-sm text-muted">Produk aktif</h2>
                <p class="mt-2 text-3xl font-semibold text-ink">{{ $activeProductCount }}</p>
            </article>
            <article class="rounded-2xl border border-line bg-paper p-5">
                <h2 class="text-sm text-muted">Menunggu konfirmasi</h2>
                <p class="mt-2 text-3xl font-semibold text-ink">{{ $pendingOrderCount }}</p>
            </article>
        </div>

        <nav class="mt-8 flex flex-wrap gap-3" aria-label="Kelola toko">
            <a class="inline-flex min-h-12 items-center rounded-full bg-earth-dark px-5 text-sm font-semibold text-white hover:bg-earth focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" href="{{ route('admin.products.index') }}">Kelola produk</a>
            <a class="inline-flex min-h-12 items-center rounded-full border border-line px-5 text-sm font-semibold text-earth-dark hover:bg-sand focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" href="{{ route('admin.settings.edit') }}">Pengaturan toko</a>
            <a class="inline-flex min-h-12 items-center rounded-full border border-line px-5 text-sm font-semibold text-earth-dark hover:bg-sand focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" href="{{ route('admin.orders.index') }}">Kelola pesanan</a>
        </nav>
    </section>
@endsection

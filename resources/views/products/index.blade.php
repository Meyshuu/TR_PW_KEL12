@extends('layouts.app')

@section('title', 'Koleksi Manik-Manik | Manik Manik')
@section('meta-description', 'Jelajahi koleksi aksesori manik-manik buatan tangan.')

@section('content')
    <section class="overflow-hidden border-b border-line bg-sand">
        <div class="mx-auto grid max-w-7xl items-center gap-8 px-5 py-14 sm:px-8 sm:py-20 lg:grid-cols-[1.2fr_0.8fr] lg:px-12 lg:py-24">
            <div class="max-w-2xl">
                <p class="mb-4 text-sm font-semibold uppercase tracking-[0.18em] text-earth-dark">Aksesori buatan tangan</p>
                <h1 class="max-w-xl text-4xl font-semibold leading-tight tracking-tight text-ink sm:text-5xl lg:text-6xl">
                    Perhiasan kecil, dibuat penuh perhatian.
                </h1>
                <p class="mt-5 max-w-xl text-base leading-7 text-muted sm:text-lg">
                    Temukan rangkaian manik dengan warna dan karakter yang terasa personal untuk setiap hari.
                </p>
                <a class="mt-8 inline-flex min-h-12 cursor-pointer items-center justify-center rounded-full bg-earth-dark px-6 text-sm font-semibold text-white transition-colors duration-200 hover:bg-earth focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" href="#collection">
                    Lihat koleksi
                    <svg aria-hidden="true" class="ml-2 size-4" viewBox="0 0 20 20" fill="none">
                        <path d="M4.5 10h11m0 0-4.5-4.5M15.5 10 11 14.5" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" />
                    </svg>
                </a>
            </div>

            <div aria-hidden="true" class="relative mx-auto flex aspect-square w-full max-w-sm items-center justify-center">
                <div class="absolute inset-3 rounded-full border border-earth/20"></div>
                <div class="absolute inset-8 rounded-full border border-rose/40"></div>
                <div class="size-44 rounded-full border-[18px] border-dotted border-earth/80 shadow-lg shadow-earth/10 sm:size-52"></div>
                <span class="absolute left-[22%] top-[25%] size-7 rounded-full bg-rose shadow-md shadow-earth/10"></span>
                <span class="absolute bottom-[23%] right-[22%] size-6 rounded-full bg-clay shadow-md shadow-earth/10"></span>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-5 py-14 sm:px-8 sm:py-16 lg:px-12 lg:py-20" id="collection" aria-labelledby="collection-title">
        <div class="mb-8 flex flex-wrap items-end justify-between gap-4 sm:mb-10">
            <div>
                <p class="mb-2 text-sm font-semibold uppercase tracking-[0.16em] text-earth-dark">Dibuat dengan cermat</p>
                <h2 class="text-3xl font-semibold tracking-tight text-ink sm:text-4xl" id="collection-title">Koleksi pilihan</h2>
            </div>
            <p class="text-sm text-muted">{{ $products->count() }} produk</p>
        </div>

        @if ($products->isEmpty())
            <div class="rounded-3xl border border-line bg-paper px-6 py-12 text-center sm:px-10">
                <p class="text-lg font-medium text-ink">Belum ada produk yang tersedia.</p>
                <p class="mt-2 text-sm text-muted">Silakan kembali lagi nanti untuk melihat koleksi terbaru.</p>
            </div>
        @else
            <div class="grid grid-cols-1 gap-x-6 gap-y-10 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($products as $product)
                    @include('products._card', ['product' => $product])
                @endforeach
            </div>
        @endif
    </section>
@endsection

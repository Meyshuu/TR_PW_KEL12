@extends('layouts.app')

@section('title', $product->name.' | Manik Manik')
@section('meta-description', $product->description)

@section('content')
    <section class="mx-auto max-w-7xl px-5 py-8 sm:px-8 sm:py-12 lg:px-12 lg:py-16">
        <nav class="mb-8 sm:mb-10" aria-label="Breadcrumb">
            <a class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-sm text-sm font-medium text-muted transition-colors duration-200 hover:text-earth-dark focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" href="{{ route('products.index') }}">
                <svg aria-hidden="true" class="size-4" viewBox="0 0 20 20" fill="none">
                    <path d="M15.5 10h-11m0 0L9 5.5M4.5 10 9 14.5" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" />
                </svg>
                Kembali ke koleksi
            </a>
        </nav>

        <div class="grid items-start gap-8 md:grid-cols-2 md:gap-12 lg:gap-20">
            <div class="aspect-square overflow-hidden rounded-3xl bg-sand">
                @if ($product->image_path)
                    <img class="size-full object-cover" src="{{ asset('storage/'.$product->image_path) }}" alt="Foto {{ $product->name }}">
                @else
                    <div class="product-placeholder size-full" role="img" aria-label="Foto {{ $product->name }} tidak tersedia">
                        <span>Foto belum tersedia</span>
                    </div>
                @endif
            </div>

            <div class="pt-1 sm:pt-4">
                <span class="{{ $product->availability === 'ready_stock' ? 'bg-sand text-earth-dark' : 'bg-rose-soft text-earth-dark' }} inline-flex rounded-full px-4 py-2 text-sm font-semibold">
                    {{ $product->availability === 'ready_stock' ? 'Ready stock' : 'Pre-order' }}
                </span>
                <h1 class="mt-5 text-3xl font-semibold leading-tight tracking-tight text-ink sm:text-4xl lg:text-5xl">{{ $product->name }}</h1>
                <p class="mt-4 text-xl font-semibold text-earth-dark">Rp {{ number_format((float) $product->price, 2, ',', '.') }}</p>
                <p class="mt-6 whitespace-pre-line text-base leading-7 text-muted">{{ $product->description }}</p>

                <div class="mt-8 rounded-2xl border border-line bg-paper p-5 sm:p-6" aria-live="polite">
                    @if ($product->availability === 'ready_stock')
                        <h2 class="font-semibold text-ink">Ready stock</h2>
                        <p class="mt-2 text-sm leading-6 text-muted">
                            {{ $product->stock_quantity > 0 ? $product->stock_quantity.' tersedia' : 'Stok habis' }}
                        </p>
                    @else
                        <h2 class="font-semibold text-ink">Pre-order</h2>
                        <p class="mt-2 text-sm leading-6 text-muted">
                            {{ $product->preorder_note ?: 'Informasi waktu pengerjaan belum tersedia.' }}
                        </p>
                    @endif
                </div>

                @if ($product->availability === 'preorder' || $product->stock_quantity > 0)
                    @auth
                        <form class="mt-6 space-y-4" method="POST" action="{{ route('cart.items.store') }}">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product->id }}">

                            @if ($product->availability === 'preorder')
                                <input type="hidden" name="quantity" value="1">
                                <p class="text-sm leading-6 text-muted">Pesanan pre-order dimulai dari 1 unit. Tambahkan unit dan isi detailnya di checkout.</p>
                            @else
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-ink" for="quantity">Jumlah</label>
                                    <input
                                        class="min-h-11 w-24 rounded-lg border border-line bg-paper px-3 text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus"
                                        id="quantity"
                                        name="quantity"
                                        type="number"
                                        min="1"
                                        max="{{ $product->stock_quantity }}"
                                        value="{{ old('quantity', 1) }}"
                                        required
                                    >
                                    @error('quantity')
                                        <p class="mt-2 text-sm text-clay" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>
                            @endif
                            @error('product_id')
                                <p class="mt-2 text-sm text-clay" role="alert">{{ $message }}</p>
                            @enderror

                            <button class="inline-flex min-h-12 cursor-pointer items-center justify-center rounded-full bg-earth-dark px-6 text-sm font-semibold text-white transition-colors duration-200 hover:bg-earth focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" type="submit">
                                Tambahkan ke keranjang
                            </button>
                            <a class="ml-3 inline-flex min-h-11 cursor-pointer items-center text-sm font-medium text-earth-dark underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" href="{{ route('cart.index') }}">
                                Lihat keranjang
                            </a>
                        </form>
                    @else
                        <div class="mt-6 rounded-2xl border border-line bg-paper p-5 sm:p-6">
                            <p class="text-sm leading-6 text-muted">Masuk atau daftar untuk menambahkan produk ke keranjang.</p>
                            <div class="mt-4 flex flex-wrap gap-3">
                                <a class="inline-flex min-h-12 items-center justify-center rounded-full bg-earth-dark px-5 text-sm font-semibold text-white hover:bg-earth focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" href="{{ route('login') }}">Masuk</a>
                                <a class="inline-flex min-h-12 items-center justify-center rounded-full border border-line px-5 text-sm font-semibold text-earth-dark hover:bg-sand focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" href="{{ route('register') }}">Daftar</a>
                            </div>
                        </div>
                    @endauth
                @else
                    <p class="mt-6 text-sm font-medium text-muted">Produk ini sedang habis.</p>
                @endif
            </div>
        </div>
    </section>
@endsection

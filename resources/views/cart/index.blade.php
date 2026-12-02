@extends('layouts.app')

@section('title', 'Keranjang | Manik Manik')
@section('meta-description', 'Tinjau produk pilihan Anda di keranjang Manik Manik.')

@section('content')
    <section class="mx-auto max-w-4xl px-5 py-10 sm:px-8 sm:py-14 lg:px-12" aria-labelledby="cart-title">
        <nav class="mb-8" aria-label="Breadcrumb">
            <a class="inline-flex min-h-11 cursor-pointer items-center rounded-sm text-sm font-medium text-muted transition-colors duration-200 hover:text-earth-dark focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" href="{{ route('products.index') }}">
                Kembali ke koleksi
            </a>
        </nav>

        <h1 class="text-3xl font-semibold tracking-tight text-ink sm:text-4xl" id="cart-title">Keranjang belanja</h1>

        @if (session('status'))
            <p class="mt-5 rounded-xl border border-line bg-sand px-4 py-3 text-sm font-medium text-earth-dark" role="status">
                {{ session('status') }}
            </p>
        @endif

        @if ($errors->any())
            <div class="mt-5 rounded-xl border border-rose bg-rose-soft px-4 py-3 text-sm text-earth-dark" role="alert">
                <p class="font-semibold">Keranjang belum diperbarui.</p>
                <ul class="mt-2 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($items->isEmpty())
            <div class="mt-8 rounded-3xl border border-line bg-paper px-6 py-12 text-center sm:px-10">
                <p class="text-lg font-medium text-ink">Keranjang Anda masih kosong.</p>
                <p class="mt-2 text-sm text-muted">Temukan aksesori yang Anda sukai dari koleksi kami.</p>
                <a class="mt-6 inline-flex min-h-12 cursor-pointer items-center justify-center rounded-full bg-earth-dark px-6 text-sm font-semibold text-white transition-colors duration-200 hover:bg-earth focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" href="{{ route('products.index') }}">
                    Jelajahi koleksi
                </a>
            </div>
        @else
            <div class="mt-8 space-y-4">
                @foreach ($items as $item)
                    @php
                        $product = $item['product'];
                        $quantity = $item['quantity'];
                        $stockWarningId = 'stock-warning-'.$product->id;
                        $stockExceeded = $product->availability === 'ready_stock' && $quantity > $product->stock_quantity;
                    @endphp
                    <article class="rounded-2xl border border-line bg-paper p-5 sm:p-6" aria-labelledby="cart-product-{{ $product->id }}">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <h2 class="font-semibold text-ink" id="cart-product-{{ $product->id }}">{{ $product->name }}</h2>
                                <p class="mt-1 text-sm text-muted">
                                    {{ $product->availability === 'ready_stock' ? 'Ready stock' : 'Pre-order' }}
                                </p>
                                <p class="mt-2 text-sm font-medium text-earth-dark">Rp {{ number_format((float) $product->price, 2, ',', '.') }} per produk</p>
                            </div>
                            <p class="font-semibold text-ink" aria-label="Subtotal produk">
                                Rp {{ number_format((float) $product->price * $quantity, 2, ',', '.') }}
                            </p>
                        </div>

                        <div class="mt-5 flex flex-wrap items-end gap-3">
                            @if ($product->availability === 'preorder')
                                <p class="max-w-xl text-sm leading-6 text-muted">Pre-order dimulai dari 1 unit. Pilih jumlah unit dan tambahkan foto serta deskripsi desain di checkout.</p>
                            @else
                                <form class="flex items-end gap-3" method="POST" action="{{ route('cart.items.update', $product) }}">
                                    @csrf
                                    @method('PATCH')
                                    <div>
                                        <label class="mb-2 block text-sm font-medium text-ink" for="quantity-{{ $product->id }}">Jumlah</label>
                                        @if ($stockExceeded)
                                            <p class="mb-2 rounded-lg border border-rose bg-rose-soft px-3 py-2 text-sm text-earth-dark" id="{{ $stockWarningId }}" role="alert">
                                                @if ($product->stock_quantity > 0)
                                                    Stok berubah. Saat ini hanya {{ $product->stock_quantity }} tersedia. Kurangi jumlah menjadi {{ $product->stock_quantity }} atau kurang untuk melanjutkan.
                                                @else
                                                    Stok berubah. Saat ini tidak ada stok tersedia. Hapus produk ini dari keranjang untuk melanjutkan.
                                                @endif
                                            </p>
                                        @endif
                                        <input
                                            class="min-h-11 w-24 rounded-lg border border-line bg-paper px-3 text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus"
                                            id="quantity-{{ $product->id }}"
                                            name="quantity"
                                            type="number"
                                            min="1"
                                            @if ($stockExceeded) aria-describedby="{{ $stockWarningId }}" @endif
                                            max="{{ $product->stock_quantity }}"
                                            value="{{ $quantity }}"
                                            required
                                        >
                                    </div>
                                    <button class="inline-flex min-h-11 cursor-pointer items-center justify-center rounded-full border border-line px-4 text-sm font-semibold text-earth-dark transition-colors duration-200 hover:bg-sand focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" type="submit">
                                        Perbarui jumlah
                                    </button>
                                </form>
                            @endif

                            <form method="POST" action="{{ route('cart.items.destroy', $product) }}">
                                @csrf
                                @method('DELETE')
                                <button class="inline-flex min-h-11 cursor-pointer items-center justify-center rounded-full px-4 text-sm font-semibold text-clay underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" type="submit">
                                    Hapus {{ $product->name }} dari keranjang
                                </button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="mt-8 rounded-2xl border border-line bg-paper p-5 sm:p-6">
                <div class="flex items-center justify-between gap-4 text-lg font-semibold text-ink">
                    <h2>Subtotal</h2>
                    <p>Rp {{ number_format((float) $subtotal, 2, ',', '.') }}</p>
                </div>
                <p class="mt-2 text-sm leading-6 text-muted">Subtotal dihitung dari harga produk saat ini. Biaya lain, jika ada, belum termasuk.</p>
                <a class="mt-5 inline-flex min-h-12 w-full cursor-pointer items-center justify-center rounded-full bg-earth-dark px-6 text-sm font-semibold text-white transition-colors duration-200 hover:bg-earth focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus sm:w-auto" href="{{ route('checkout.create') }}">
                    Lanjut ke checkout
                </a>
            </div>
        @endif
    </section>
@endsection

@extends('layouts.app')

@section('title', 'Kelola Produk | Manik Manik')
@section('meta-description', 'Kelola produk ready stock dan pre-order.')

@section('content')
    <section class="mx-auto max-w-7xl px-5 py-10 sm:px-8 sm:py-14 lg:px-12" aria-labelledby="products-title">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <a class="text-sm font-medium text-earth-dark underline underline-offset-4" href="{{ route('admin.dashboard') }}">Panel admin</a>
                <h1 class="mt-3 text-3xl font-semibold tracking-tight text-ink sm:text-4xl" id="products-title">Kelola produk</h1>
            </div>
            <a class="inline-flex min-h-12 items-center rounded-full bg-earth-dark px-5 text-sm font-semibold text-white hover:bg-earth focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" href="{{ route('admin.products.create') }}">Tambah produk</a>
        </div>

        @if (session('status'))
            <p class="mt-5 rounded-xl border border-line bg-sand px-4 py-3 text-sm text-earth-dark" role="status">{{ session('status') }}</p>
        @endif

        <div class="mt-8 space-y-3">
            @forelse ($products as $product)
                <article class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-line bg-paper p-5">
                    <div>
                        <h2 class="font-semibold text-ink">{{ $product->name }}</h2>
                        <p class="mt-1 text-sm text-muted">{{ $product->availability === 'ready_stock' ? 'Ready stock · '.$product->stock_quantity.' tersedia' : 'Pre-order' }} · Rp {{ number_format((float) $product->price, 2, ',', '.') }} · {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <a class="inline-flex min-h-11 items-center rounded-full border border-line px-4 text-sm font-semibold text-earth-dark hover:bg-sand focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" href="{{ route('admin.products.edit', $product) }}">Ubah</a>
                        <form method="POST" action="{{ route('admin.products.activation', $product) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="is_active" value="{{ $product->is_active ? '0' : '1' }}">
                            <button class="inline-flex min-h-11 items-center rounded-full px-4 text-sm font-semibold text-earth-dark underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" type="submit">{{ $product->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                        </form>
                        <form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Hapus produk ini secara permanen?')">
                            @csrf
                            @method('DELETE')
                            <button class="inline-flex min-h-11 items-center rounded-full px-4 text-sm font-semibold text-clay underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" type="submit">Hapus permanen</button>
                        </form>
                    </div>
                </article>
            @empty
                <p class="rounded-2xl border border-line bg-paper p-6 text-muted">Belum ada produk.</p>
            @endforelse
        </div>
        <div class="mt-6">{{ $products->links() }}</div>
    </section>
@endsection

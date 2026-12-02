@extends('layouts.app')

@section('title', 'Checkout | Manik Manik')
@section('meta-description', 'Lengkapi informasi untuk mengirim pesanan Manik Manik.')

@section('content')
    <section class="mx-auto max-w-4xl px-5 py-10 sm:px-8 sm:py-14 lg:px-12" aria-labelledby="checkout-title">
        <nav class="mb-8" aria-label="Breadcrumb">
            <a class="inline-flex min-h-11 cursor-pointer items-center rounded-sm text-sm font-medium text-muted transition-colors duration-200 hover:text-earth-dark focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" href="{{ route('cart.index') }}">
                Kembali ke keranjang
            </a>
        </nav>

        <h1 class="text-3xl font-semibold tracking-tight text-ink sm:text-4xl" id="checkout-title">Informasi pesanan</h1>
        <p class="mt-3 max-w-2xl text-sm leading-6 text-muted">Isi informasi berikut agar penjual dapat menghubungi Anda untuk konfirmasi pesanan, pengiriman, dan instruksi pembayaran.</p>

        @if ($errors->any())
            <div class="mt-5 rounded-xl border border-rose bg-rose-soft px-4 py-3 text-sm text-earth-dark" role="alert">
                <p class="font-semibold">Pesanan belum dapat diproses.</p>
                <ul class="mt-2 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($items->isEmpty())
            <div class="mt-8 rounded-3xl border border-line bg-paper px-6 py-10 text-center sm:px-10">
                <p class="text-lg font-medium text-ink">Keranjang Anda masih kosong.</p>
                <a class="mt-5 inline-flex min-h-12 cursor-pointer items-center justify-center rounded-full bg-earth-dark px-6 text-sm font-semibold text-white transition-colors duration-200 hover:bg-earth focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" href="{{ route('cart.index') }}">
                    Kembali ke keranjang
                </a>
            </div>
        @else
            <div class="mt-8 rounded-2xl border border-line bg-paper p-5 sm:p-6">
                <h2 class="font-semibold text-ink">Ringkasan belanja</h2>
                <ul class="mt-4 divide-y divide-line">
                    @foreach ($items as $item)
                        <li class="flex items-start justify-between gap-4 py-3 text-sm" @if ($item['product']->availability === 'preorder') data-preorder-summary="{{ $item['product']->id }}" data-price-cents="{{ (int) round((float) $item['product']->price * 100) }}" @endif>
                            <span class="text-muted">{{ $item['product']->name }} × <span data-summary-quantity>{{ $item['quantity'] }}</span></span>
                            <span class="shrink-0 font-medium text-ink" @if ($item['product']->availability === 'preorder') data-summary-total @endif>Rp {{ number_format((float) $item['product']->price * $item['quantity'], 2, ',', '.') }}</span>
                        </li>
                    @endforeach
                </ul>
                <div class="mt-2 flex items-center justify-between gap-4 border-t border-line pt-4 font-semibold text-ink">
                    <h3>Subtotal</h3>
                    <p data-checkout-subtotal data-base-cents="{{ (int) round((float) $subtotal * 100) }}">Rp {{ number_format((float) $subtotal, 2, ',', '.') }}</p>
                </div>
                <p class="mt-2 text-sm leading-6 text-muted">Biaya pengiriman belum termasuk dalam subtotal.</p>
            </div>

            <form class="mt-8 space-y-5 rounded-2xl border border-line bg-paper p-5 sm:p-6" method="POST" enctype="multipart/form-data" action="{{ route('checkout.store') }}" data-max-preorder-units="{{ $maxPreorderUnits }}">
                @csrf
                @if ($preorderUnitCount > 0)
                    @if ($maxPreorderUnits === 0)
                        <p class="text-sm text-clay" role="alert">Unggah foto pre-order tidak tersedia saat ini. Silakan hubungi penjual.</p>
                    @else
                        <p class="text-sm text-muted" role="status" aria-live="polite">
                            Unit pre-order: <span data-total-preorder-count>{{ $preorderUnitCount }}</span> dari {{ $maxPreorderUnits }} unit per checkout (batas unggahan foto).
                        </p>
                    @endif
                @endif
                @foreach ($items as $item)
                    @if ($item['product']->availability === 'preorder')
                        @php
                            $product = $item['product'];
                            $productId = $product->id;
                            $oldUnits = old('preorder_units.'.$productId, [1 => []]);
                            $unitNumbers = is_array($oldUnits) && $oldUnits !== [] ? array_keys($oldUnits) : [1];
                        @endphp
                        @include('preorders._unit-fields', [
                            'groupKey' => $productId,
                            'title' => $product->name,
                            'oldUnits' => $oldUnits,
                            'unitNumbers' => $unitNumbers,
                        ])
                    @endif
                @endforeach
                <div>
                    <label class="mb-2 block text-sm font-medium text-ink" for="customer_name">Nama</label>
                    <input class="min-h-12 w-full rounded-lg border border-line bg-paper px-4 text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus" id="customer_name" name="customer_name" type="text" autocomplete="name" value="{{ old('customer_name') }}" maxlength="255" required>
                </div>
                <div>
                    <label class="mb-2 block text-sm font-medium text-ink" for="whatsapp">Nomor WhatsApp</label>
                    <input class="min-h-12 w-full rounded-lg border border-line bg-paper px-4 text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus" id="whatsapp" name="whatsapp" type="tel" autocomplete="tel" inputmode="tel" value="{{ old('whatsapp') }}" maxlength="30" aria-describedby="whatsapp-help" required>
                    <p class="mt-2 text-sm text-muted" id="whatsapp-help">Gunakan nomor yang aktif agar penjual dapat menghubungi Anda.</p>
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
                    Buat pesanan
                </button>
            </form>
        @endif
    </section>
@endsection

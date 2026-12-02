@extends('layouts.app')

@section('title', 'Detail Pesanan | Panel Admin')
@section('meta-description', 'Lihat kontak pelanggan dan proses status pesanan.')

@section('content')
    <section class="mx-auto max-w-4xl px-5 py-10 sm:px-8 sm:py-14 lg:px-12" aria-labelledby="order-title">
        <a class="text-sm font-medium text-earth-dark underline underline-offset-4" href="{{ route('admin.orders.index') }}">Kembali ke pesanan</a>
        <h1 class="mt-4 text-3xl font-semibold tracking-tight text-ink sm:text-4xl" id="order-title">Pesanan {{ $order->order_number }}</h1>
        <p class="mt-3 text-sm text-muted">Status saat ini: {{ str_replace('_', ' ', $order->status) }}</p>

        @if (session('status'))
            <p class="mt-5 rounded-xl border border-line bg-sand px-4 py-3 text-sm text-earth-dark" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <div class="mt-5 rounded-xl border border-rose bg-rose-soft px-4 py-3 text-sm text-earth-dark" role="alert">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="mt-8 rounded-2xl border border-line bg-paper p-5 sm:p-6">
            <h2 class="font-semibold text-ink">Informasi pelanggan</h2>
            <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-muted">Nama</dt><dd class="mt-1 font-medium text-ink">{{ $order->customer_name }}</dd></div>
                <div><dt class="text-muted">WhatsApp</dt><dd class="mt-1 font-medium text-ink">{{ $order->whatsapp }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-muted">Alamat</dt><dd class="mt-1 whitespace-pre-line font-medium text-ink">{{ $order->address }}</dd></div>
                @if ($order->note)
                    <div class="sm:col-span-2"><dt class="text-muted">Catatan pesanan</dt><dd class="mt-1 whitespace-pre-line font-medium text-ink">{{ $order->note }}</dd></div>
                @endif
            </dl>
        </div>

        <div class="mt-5 rounded-2xl border border-line bg-paper p-5 sm:p-6">
            <h2 class="font-semibold text-ink">Item pesanan</h2>
            <div class="mt-4 space-y-5">
                @foreach ($order->items as $item)
                    <article class="border-t border-line pt-4">
                        <div class="flex flex-wrap justify-between gap-3 text-sm">
                            <h3 class="font-medium text-ink">{{ $item->product_name }} × {{ $item->quantity }}</h3>
                            @if ($item->unit_price === null)
                                <p class="font-medium text-earth-dark">Menunggu konfirmasi harga</p>
                            @else
                                <p class="text-ink">Rp {{ number_format((float) $item->unit_price * $item->quantity, 2, ',', '.') }}</p>
                            @endif
                        </div>
                        @foreach ($item->customizations as $customization)
                            <div class="mt-3 rounded-xl bg-sand p-4">
                                <p class="text-sm font-semibold text-ink">Unit {{ $customization->unit_number }}</p>
                                <p class="mt-2 whitespace-pre-line text-sm leading-6 text-muted">{{ $customization->description }}</p>
                                <a class="mt-3 inline-flex min-h-11 items-center text-sm font-semibold text-earth-dark underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" href="{{ route('order-customizations.photo', $customization) }}">Lihat foto referensi</a>
                            </div>
                        @endforeach
                    </article>
                @endforeach
            </div>
            <div class="mt-5 flex justify-between border-t border-line pt-4 font-semibold text-ink">
                <span>{{ $order->subtotal === null ? 'Harga' : 'Subtotal' }}</span>
                @if ($order->subtotal === null)
                    <span class="text-earth-dark">Menunggu konfirmasi harga</span>
                @else
                    <span>Rp {{ number_format((float) $order->subtotal, 2, ',', '.') }}</span>
                @endif
            </div>
        </div>

        <form class="mt-5 flex flex-wrap items-end gap-3 rounded-2xl border border-line bg-paper p-5 sm:p-6" method="POST" action="{{ route('admin.orders.status', $order) }}">
            @csrf
            @method('PATCH')
            <div class="min-w-52 flex-1">
                <label class="mb-2 block text-sm font-medium text-ink" for="status">Ubah status pesanan</label>
                <select class="min-h-12 w-full rounded-lg border border-line bg-paper px-4 text-ink" id="status" name="status" required>
                    @foreach (['pending_confirmation' => 'Menunggu konfirmasi', 'confirmed' => 'Dikonfirmasi', 'processing' => 'Diproses', 'shipped' => 'Dikirim', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'] as $value => $label)
                        <option value="{{ $value }}" @selected($order->status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <p class="mt-2 text-sm text-muted">Ready stock dikurangi saat dikonfirmasi dan dipulihkan bila dibatalkan sebelum dikirim.</p>
            </div>
            <button class="inline-flex min-h-12 items-center justify-center rounded-full bg-earth-dark px-5 text-sm font-semibold text-white hover:bg-earth focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" type="submit">Simpan status</button>
        </form>
    </section>
@endsection

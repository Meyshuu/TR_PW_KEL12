<article>
    <a class="group block cursor-pointer rounded-3xl focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" href="{{ route('products.show', $product) }}" aria-label="Lihat detail {{ $product->name }}">
        <div class="aspect-square overflow-hidden rounded-3xl bg-sand">
            @if ($product->image_path)
                <img class="size-full object-cover transition-transform duration-300 group-hover:scale-[1.03]" src="{{ asset('storage/'.$product->image_path) }}" alt="Foto {{ $product->name }}" loading="lazy" decoding="async">
            @else
                <div class="product-placeholder size-full" role="img" aria-label="Foto {{ $product->name }} tidak tersedia">
                    <span>Foto belum tersedia</span>
                </div>
            @endif
        </div>

        <div class="flex items-start justify-between gap-3 pt-4">
            <div class="min-w-0">
                <h3 class="break-words text-base font-semibold leading-snug text-ink transition-colors duration-200 group-hover:text-earth-dark">{{ $product->name }}</h3>
                <p class="mt-2 text-sm font-medium text-earth-dark">Rp {{ number_format((float) $product->price, 2, ',', '.') }}</p>
            </div>
            <span class="{{ $product->availability === 'ready_stock' ? 'bg-sand text-earth-dark' : 'bg-rose-soft text-earth-dark' }} shrink-0 rounded-full px-3 py-1.5 text-xs font-semibold">
                {{ $product->availability === 'ready_stock' ? 'Ready stock' : 'Pre-order' }}
            </span>
        </div>
    </a>
</article>

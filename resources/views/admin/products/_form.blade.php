<form class="mt-8 space-y-5 rounded-2xl border border-line bg-paper p-5 sm:p-6" method="POST" enctype="multipart/form-data" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}">
    @csrf
    @if ($product->exists)
        @method('PUT')
    @endif
    <div>
        <label class="mb-2 block text-sm font-medium text-ink" for="name">Nama produk</label>
        <input class="min-h-12 w-full rounded-lg border border-line bg-paper px-4 text-ink" id="name" name="name" value="{{ old('name', $product->name) }}" maxlength="255" required>
        @error('name')<p class="mt-2 text-sm text-clay" role="alert">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="mb-2 block text-sm font-medium text-ink" for="slug">Slug URL</label>
        <input class="min-h-12 w-full rounded-lg border border-line bg-paper px-4 text-ink" id="slug" name="slug" value="{{ old('slug', $product->slug) }}" maxlength="255" required>
        @error('slug')<p class="mt-2 text-sm text-clay" role="alert">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="mb-2 block text-sm font-medium text-ink" for="description">Deskripsi</label>
        <textarea class="min-h-28 w-full rounded-lg border border-line bg-paper px-4 py-3 text-ink" id="description" name="description" rows="4" maxlength="10000" required>{{ old('description', $product->description) }}</textarea>
        @error('description')<p class="mt-2 text-sm text-clay" role="alert">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="mb-2 block text-sm font-medium text-ink" for="price">Harga (Rp)</label>
        <input class="min-h-12 w-full rounded-lg border border-line bg-paper px-4 text-ink" id="price" name="price" type="number" min="0" step="0.01" value="{{ old('price', $product->price) }}" required>
        @error('price')<p class="mt-2 text-sm text-clay" role="alert">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="mb-2 block text-sm font-medium text-ink" for="availability">Ketersediaan</label>
        <select class="min-h-12 w-full rounded-lg border border-line bg-paper px-4 text-ink" id="availability" name="availability" required>
            <option value="ready_stock" @selected(old('availability', $product->availability) === 'ready_stock')>Ready stock</option>
            <option value="preorder" @selected(old('availability', $product->availability) === 'preorder')>Pre-order</option>
        </select>
        @error('availability')<p class="mt-2 text-sm text-clay" role="alert">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="mb-2 block text-sm font-medium text-ink" for="stock_quantity">Jumlah stok ready stock</label>
        <input class="min-h-12 w-full rounded-lg border border-line bg-paper px-4 text-ink" id="stock_quantity" name="stock_quantity" type="number" min="0" value="{{ old('stock_quantity', $product->stock_quantity) }}">
        @error('stock_quantity')<p class="mt-2 text-sm text-clay" role="alert">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="mb-2 block text-sm font-medium text-ink" for="preorder_note">Catatan pre-order</label>
        <textarea class="min-h-24 w-full rounded-lg border border-line bg-paper px-4 py-3 text-ink" id="preorder_note" name="preorder_note" rows="3" maxlength="2000">{{ old('preorder_note', $product->preorder_note) }}</textarea>
        @error('preorder_note')<p class="mt-2 text-sm text-clay" role="alert">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="mb-2 block text-sm font-medium text-ink" for="image">Foto produk (JPEG, PNG, atau WebP · maks. 5 MB)</label>
        <input class="min-h-12 w-full rounded-lg border border-line bg-paper px-4 py-2 text-ink" id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp">
        @error('image')<p class="mt-2 text-sm text-clay" role="alert">{{ $message }}</p>@enderror
    </div>
    <label class="flex min-h-11 items-center gap-3 text-sm font-medium text-ink">
        <input name="is_active" type="checkbox" value="1" @checked(old('is_active', $product->exists ? $product->is_active : true))>
        Produk aktif dan terlihat di katalog
    </label>
    <button class="inline-flex min-h-12 w-full items-center justify-center rounded-full bg-earth-dark px-6 text-sm font-semibold text-white hover:bg-earth focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus sm:w-auto" type="submit">{{ $product->exists ? 'Simpan perubahan' : 'Buat produk' }}</button>
</form>

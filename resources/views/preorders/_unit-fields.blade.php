@php
    $groupPath = 'preorder_units.'.$groupKey;
@endphp

<section
    class="space-y-4 rounded-xl border border-line bg-sand/50 p-4 sm:p-5"
    data-preorder-group
    data-product-id="{{ $groupKey }}"
    aria-labelledby="preorder-title-{{ $groupKey }}"
>
    <div>
        <h2 class="font-semibold text-ink" id="preorder-title-{{ $groupKey }}">{{ $title }} · <span data-unit-count>{{ count($unitNumbers) }}</span> unit</h2>
        <p class="mt-1 text-sm text-muted">Setiap unit memerlukan satu foto referensi dan deskripsi desain.</p>
    </div>
    <div class="space-y-4" data-unit-list>
        @foreach ($unitNumbers as $unitNumber)
            @php
                $unit = $oldUnits[$unitNumber] ?? [];
                $unit = is_array($unit) ? $unit : [];
                $descriptionKey = $groupPath.'.'.$unitNumber.'.description';
                $photoKey = $groupPath.'.'.$unitNumber.'.reference_photo';
            @endphp
            <fieldset class="space-y-4 rounded-xl border border-line bg-paper p-4" data-unit-card data-unit-number="{{ $unitNumber }}">
                <legend class="px-1 font-medium text-ink">Unit <span data-unit-label>{{ $unitNumber }}</span></legend>
                <div>
                    <label class="mb-2 block text-sm font-medium text-ink" for="preorder-{{ $groupKey }}-{{ $unitNumber }}-photo">Foto referensi (wajib · JPEG, PNG, atau WebP · maks. 5 MB)</label>
                    <input class="min-h-12 w-full rounded-lg border border-line bg-paper px-3 py-2 text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus" id="preorder-{{ $groupKey }}-{{ $unitNumber }}-photo" name="preorder_units[{{ $groupKey }}][{{ $unitNumber }}][reference_photo]" type="file" accept="image/jpeg,image/png,image/webp" required>
                    @error($photoKey)
                        <p class="mt-2 text-sm text-clay" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="mb-2 block text-sm font-medium text-ink" for="preorder-{{ $groupKey }}-{{ $unitNumber }}-description">Deskripsi desain (wajib)</label>
                    <textarea class="min-h-24 w-full rounded-lg border border-line bg-paper px-4 py-3 text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus" id="preorder-{{ $groupKey }}-{{ $unitNumber }}-description" name="preorder_units[{{ $groupKey }}][{{ $unitNumber }}][description]" maxlength="2000" rows="3" required>{{ old($descriptionKey, $unit['description'] ?? '') }}</textarea>
                    @error($descriptionKey)
                        <p class="mt-2 text-sm text-clay" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                @if ((int) $unitNumber > 1)
                    <button class="inline-flex min-h-11 items-center rounded-full px-3 text-sm font-semibold text-clay underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" type="button" data-remove-unit>Hapus unit {{ $unitNumber }}</button>
                @endif
            </fieldset>
        @endforeach
    </div>
    <template data-unit-template>
        <fieldset class="space-y-4 rounded-xl border border-line bg-paper p-4" data-unit-card data-unit-number="__UNIT__">
            <legend class="px-1 font-medium text-ink">Unit <span data-unit-label>__UNIT__</span></legend>
            <div>
                <label class="mb-2 block text-sm font-medium text-ink" for="preorder-{{ $groupKey }}-__UNIT__-photo">Foto referensi (wajib · JPEG, PNG, atau WebP · maks. 5 MB)</label>
                <input class="min-h-12 w-full rounded-lg border border-line bg-paper px-3 py-2 text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus" id="preorder-{{ $groupKey }}-__UNIT__-photo" name="preorder_units[{{ $groupKey }}][__UNIT__][reference_photo]" type="file" accept="image/jpeg,image/png,image/webp" required>
            </div>
            <div>
                <label class="mb-2 block text-sm font-medium text-ink" for="preorder-{{ $groupKey }}-__UNIT__-description">Deskripsi desain (wajib)</label>
                <textarea class="min-h-24 w-full rounded-lg border border-line bg-paper px-4 py-3 text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus" id="preorder-{{ $groupKey }}-__UNIT__-description" name="preorder_units[{{ $groupKey }}][__UNIT__][description]" maxlength="2000" rows="3" required></textarea>
            </div>
            <button class="inline-flex min-h-11 items-center rounded-full px-3 text-sm font-semibold text-clay underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus" type="button" data-remove-unit>Hapus unit __UNIT__</button>
        </fieldset>
    </template>
    @error($groupPath)
        <p class="text-sm text-clay" role="alert">{{ $message }}</p>
    @enderror
    <button class="inline-flex min-h-11 items-center rounded-full border border-earth-dark px-4 text-sm font-semibold text-earth-dark hover:bg-sand focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus disabled:cursor-not-allowed disabled:opacity-50" type="button" data-add-unit @if (count($unitNumbers) >= $maxPreorderUnits) disabled @endif>+ Tambah unit</button>
</section>

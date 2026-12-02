<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PreorderUnitValidator
{
    /**
     * @param  array<int, int|string>  $groupKeys
     * @return array<int|string, array<int, array{description: string, reference_photo: \Illuminate\Http\UploadedFile}>>
     */
    public function validate(Request $request, array $groupKeys): array
    {
        $groupKeys = array_map('strval', $groupKeys);

        if ($groupKeys === []) {
            if ($request->has('preorder_units')) {
                throw ValidationException::withMessages([
                    'preorder_units' => 'Detail pre-order tidak sesuai dengan keranjang.',
                ]);
            }

            return [];
        }

        $allData = $request->all();
        $unitData = $allData['preorder_units'] ?? null;
        $maxUploadFiles = max(0, (int) ini_get('max_file_uploads'));
        $rules = [
            'preorder_units' => [
                'required',
                'array',
                function (string $attribute, mixed $value, \Closure $fail) use ($groupKeys, $maxUploadFiles): void {
                    if (! is_array($value)
                        || array_diff(array_map('strval', array_keys($value)), $groupKeys) !== []
                        || array_diff($groupKeys, array_map('strval', array_keys($value))) !== []) {
                        $fail('Detail pre-order tidak sesuai dengan keranjang.');

                        return;
                    }

                    $totalUnits = 0;
                    foreach ($value as $units) {
                        if (is_array($units)) {
                            $totalUnits += count($units);
                        }
                    }

                    if ($totalUnits > $maxUploadFiles) {
                        $fail('Jumlah unit pre-order melebihi batas unggahan server (maks. '.$maxUploadFiles.' unit per checkout).');
                    }
                },
            ],
        ];

        if (! is_array($unitData)) {
            $unitData = [];
        }

        foreach ($groupKeys as $groupKey) {
            $units = $unitData[$groupKey] ?? null;
            $unitPath = 'preorder_units.'.$groupKey;
            $rules[$unitPath] = ['required', 'array', 'min:1'];

            if (! is_array($units) || array_keys($units) !== range(1, count($units))) {
                $rules[$unitPath][] = function (string $attribute, mixed $value, \Closure $fail): void {
                    $fail('Unit pre-order harus berurutan dan dimulai dari 1.');
                };
                continue;
            }

            foreach (array_keys($units) as $unitNumber) {
                $descriptionKey = $unitPath.'.'.$unitNumber.'.description';
                $photoKey = $unitPath.'.'.$unitNumber.'.reference_photo';
                $rules[$descriptionKey] = [
                    'required',
                    'string',
                    'max:2000',
                    function (string $attribute, mixed $value, \Closure $fail): void {
                        if (is_string($value) && trim($value) === '') {
                            $fail('Deskripsi desain wajib diisi.');
                        }
                    },
                ];
                $rules[$photoKey] = ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'];
            }
        }

        Validator::make($allData, $rules)->validate();

        $validated = [];
        foreach ($groupKeys as $groupKey) {
            foreach ($unitData[$groupKey] as $unitNumber => $unit) {
                $validated[$groupKey][(int) $unitNumber] = [
                    'description' => $unit['description'],
                    'reference_photo' => $unit['reference_photo'],
                ];
            }
        }

        return $validated;
    }
}

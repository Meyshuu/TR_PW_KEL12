<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StoreSettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings.edit', [
            'whatsappNumber' => StoreSetting::valueFor('whatsapp_number'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'whatsapp_number' => [
                'required',
                'string',
                'max:30',
                'regex:/^\+?[0-9\s().-]+$/',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! is_string($value)) {
                        return;
                    }

                    $digits = preg_replace('/\D/', '', $value);

                    if (strlen($digits) < 8 || strlen($digits) > 20) {
                        $fail('Masukkan nomor WhatsApp yang valid.');
                    }
                },
            ],
        ]);

        StoreSetting::setValue('whatsapp_number', $data['whatsapp_number']);

        return redirect()->route('admin.settings.edit')->with('status', 'Nomor WhatsApp toko berhasil disimpan.');
    }
}

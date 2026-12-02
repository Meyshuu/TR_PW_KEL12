<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderNumberGenerator;
use App\Services\PreorderUnitValidator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class PreorderRequestController extends Controller
{
    public function create(): View
    {
        return view('products.preorders', [
            'maxPreorderUnits' => max(0, (int) ini_get('max_file_uploads')),
        ]);
    }

    public function store(Request $request, PreorderUnitValidator $unitValidator, OrderNumberGenerator $orderNumberGenerator): RedirectResponse
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'whatsapp' => [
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
            'address' => ['required', 'string', 'max:2000'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);
        $units = $unitValidator->validate($request, ['custom'])['custom'];
        $storedPhotoPaths = [];

        try {
            $order = DB::transaction(function () use ($request, $data, $units, $orderNumberGenerator, &$storedPhotoPaths): Order {
                $order = Order::create([
                    'order_number' => $orderNumberGenerator->generate(),
                    'user_id' => $request->user()?->id,
                    'customer_name' => $data['customer_name'],
                    'whatsapp' => $data['whatsapp'],
                    'address' => $data['address'],
                    'note' => $data['note'] ?? null,
                    'subtotal' => null,
                    'status' => 'pending_confirmation',
                ]);
                $orderItem = $order->items()->create([
                    'product_id' => null,
                    'product_name' => 'Produk Custom',
                    'unit_price' => null,
                    'quantity' => count($units),
                    'availability' => 'preorder',
                ]);

                foreach ($units as $unitNumber => $unit) {
                    $path = $unit['reference_photo']->store('order-references', 'local');

                    if (! is_string($path) || $path === '') {
                        throw new RuntimeException('Foto referensi tidak dapat disimpan. Silakan coba kembali.');
                    }

                    $storedPhotoPaths[] = $path;
                    $orderItem->customizations()->create([
                        'unit_number' => $unitNumber,
                        'description' => trim($unit['description']),
                        'reference_photo_path' => $path,
                    ]);
                }

                return $order;
            });
        } catch (Throwable $exception) {
            if ($storedPhotoPaths !== []) {
                Storage::disk('local')->delete($storedPhotoPaths);
            }

            throw $exception;
        }

        return redirect()->route('orders.confirmation', $order->order_number);
    }
}

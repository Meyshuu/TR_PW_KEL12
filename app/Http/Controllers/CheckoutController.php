<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Services\OrderNumberGenerator;
use App\Services\PreorderUnitValidator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class CheckoutController extends Controller
{
    public function create(Request $request): View
    {
        $cart = $this->validCart($request->session()->get('cart', []));
        $products = Product::query()
            ->whereIn('id', array_keys($cart))
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        $items = collect($cart)
            ->filter(fn ($quantity, $productId) => $products->has($productId))
            ->map(fn ($quantity, $productId) => [
                'product' => $products->get($productId),
                'quantity' => $products->get($productId)->availability === 'preorder' ? 1 : (int) $quantity,
            ]);
        $cleanCart = $items->mapWithKeys(fn (array $item, int|string $productId) => [
            $productId => $item['quantity'],
        ])->all();

        if ($cleanCart !== $request->session()->get('cart', [])) {
            $request->session()->put('cart', $cleanCart);
        }

        return view('checkout.create', [
            'items' => $items,
            'subtotal' => $items->sum(fn (array $item) => (float) $item['product']->price * $item['quantity']),
            'maxPreorderUnits' => max(0, (int) ini_get('max_file_uploads')),
            'preorderUnitCount' => $items->sum(fn (array $item) => $item['product']->availability === 'preorder' ? 1 : 0),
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
        $storedPhotoPaths = [];

        try {
            $order = DB::transaction(function () use ($request, $data, $unitValidator, $orderNumberGenerator, &$storedPhotoPaths): Order {
                $quantities = $this->validCart($request->session()->get('cart', []));

                if ($quantities === []) {
                    throw ValidationException::withMessages([
                        'cart' => 'Keranjang Anda masih kosong.',
                    ]);
                }

                $products = Product::query()
                    ->whereIn('id', array_keys($quantities))
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                if ($products->count() !== count($quantities)) {
                    throw ValidationException::withMessages([
                        'cart' => 'Ada produk yang sudah tidak tersedia. Periksa kembali keranjang Anda.',
                    ]);
                }

                foreach ($products as $productId => $product) {
                    if ($product->availability === 'preorder') {
                        $quantities[$productId] = 1;
                    }
                }

                $preorderProducts = $products->filter(fn (Product $product) => $product->availability === 'preorder');
                $preorderUnits = $unitValidator->validate($request, $preorderProducts->keys()->all());

                foreach ($preorderProducts as $productId => $product) {
                    $quantities[$productId] = count($preorderUnits[$productId]);
                }

                $subtotalCents = 0;
                $maxSubtotalCents = 999999999999;

                foreach ($quantities as $productId => $quantity) {
                    $product = $products->get($productId);

                    if ($product->availability === 'ready_stock' && $quantity > $product->stock_quantity) {
                        throw ValidationException::withMessages([
                            'cart' => 'Stok produk berubah. Periksa kembali jumlah di keranjang Anda.',
                        ]);
                    }

                    $priceCents = (int) str_replace('.', '', (string) $product->price);

                    if ($priceCents < 0 || ($priceCents > 0 && $quantity > intdiv($maxSubtotalCents - $subtotalCents, $priceCents))) {
                        throw ValidationException::withMessages([
                            'cart' => 'Subtotal keranjang melebihi batas yang dapat diproses.',
                        ]);
                    }

                    $subtotalCents += $priceCents * $quantity;
                }

                $order = Order::create([
                    'order_number' => $orderNumberGenerator->generate(),
                    'user_id' => $request->user()?->id,
                    'customer_name' => $data['customer_name'],
                    'whatsapp' => $data['whatsapp'],
                    'address' => $data['address'],
                    'note' => $data['note'] ?? null,
                    'subtotal' => intdiv($subtotalCents, 100).'.'.str_pad((string) ($subtotalCents % 100), 2, '0', STR_PAD_LEFT),
                    'status' => 'pending_confirmation',
                ]);

                foreach ($quantities as $productId => $quantity) {
                    $product = $products->get($productId);
                    $orderItem = $order->items()->create([
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'unit_price' => $product->price,
                        'quantity' => $quantity,
                        'availability' => $product->availability,
                    ]);

                    if ($product->availability !== 'preorder') {
                        continue;
                    }

                    foreach ($preorderUnits[$productId] as $unitNumber => $unit) {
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
                }

                return $order;
            });
        } catch (Throwable $exception) {
            if ($storedPhotoPaths !== []) {
                Storage::disk('local')->delete($storedPhotoPaths);
            }

            throw $exception;
        }

        $request->session()->forget('cart');

        return redirect()->route('orders.confirmation', $order->order_number);
    }

    public function confirmation(string $orderNumber): View
    {
        $order = Order::query()->where('order_number', $orderNumber)->firstOrFail();
        $whatsappNumber = StoreSetting::valueFor('whatsapp_number');
        $whatsappDigits = $whatsappNumber === null ? null : preg_replace('/\D/', '', $whatsappNumber);
        $whatsappUrl = $whatsappDigits
            ? 'https://wa.me/'.$whatsappDigits.'?text='.rawurlencode('Halo, saya ingin menanyakan pesanan '.$order->order_number.'.')
            : null;

        return view('orders.confirmation', compact('order', 'whatsappNumber', 'whatsappUrl'));
    }

    private function validCart(mixed $cart): array
    {
        if (! is_array($cart)) {
            return [];
        }

        return array_filter($cart, fn ($quantity, $productId) => ctype_digit((string) $productId)
            && (int) $productId > 0
            && filter_var($quantity, FILTER_VALIDATE_INT) !== false
            && (int) $quantity > 0, ARRAY_FILTER_USE_BOTH);
    }

}

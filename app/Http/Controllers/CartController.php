<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Request $request): View
    {
        $cart = $request->session()->get('cart', []);

        if (! is_array($cart)) {
            $cart = [];
        }

        $cart = array_filter($cart, fn ($quantity, $productId) => ctype_digit((string) $productId)
            && (int) $productId > 0
            && filter_var($quantity, FILTER_VALIDATE_INT) !== false
            && (int) $quantity > 0, ARRAY_FILTER_USE_BOTH);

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

        return view('cart.index', [
            'items' => $items,
            'subtotal' => $items->sum(fn (array $item) => (float) $item['product']->price * $item['quantity']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')->where('is_active', true)],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $product = Product::query()
            ->whereKey($data['product_id'])
            ->where('is_active', true)
            ->firstOrFail();
        $cart = $request->session()->get('cart', []);
        $cart = is_array($cart) ? $cart : [];
        $quantity = $product->availability === 'preorder' ? 1 : (int) $data['quantity'];

        $this->validateStock($product, (int) ($cart[$product->id] ?? 0) + $quantity);

        $cart[$product->id] = $product->availability === 'preorder'
            ? 1
            : (int) ($cart[$product->id] ?? 0) + $quantity;
        $request->session()->put('cart', $cart);

        return redirect()->route('cart.index')->with('status', 'Produk berhasil ditambahkan ke keranjang.');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        abort_unless($product->is_active, 404);

        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $cart = $request->session()->get('cart', []);
        $cart = is_array($cart) ? $cart : [];

        if (! array_key_exists($product->id, $cart)) {
            return redirect()->route('cart.index');
        }

        $quantity = $product->availability === 'preorder' ? 1 : (int) $data['quantity'];
        $this->validateStock($product, $quantity);

        $cart[$product->id] = $quantity;
        $request->session()->put('cart', $cart);

        return redirect()->route('cart.index')->with('status', 'Jumlah produk di keranjang diperbarui.');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $cart = $request->session()->get('cart', []);
        $cart = is_array($cart) ? $cart : [];
        unset($cart[$product->id]);
        $request->session()->put('cart', $cart);

        return redirect()->route('cart.index')->with('status', 'Produk dihapus dari keranjang.');
    }

    private function validateStock(Product $product, int $quantity): void
    {
        if ($product->availability === 'ready_stock' && $quantity > $product->stock_quantity) {
            throw ValidationException::withMessages([
                'quantity' => 'Jumlah melebihi stok yang tersedia.',
            ]);
        }
    }
}

<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderStatusService
{
    private const TRANSITIONS = [
        'pending_confirmation' => ['confirmed', 'cancelled'],
        'confirmed' => ['processing', 'cancelled'],
        'processing' => ['shipped', 'cancelled'],
        'shipped' => ['completed'],
        'completed' => [],
        'cancelled' => [],
    ];

    public function transition(Order $order, string $nextStatus): Order
    {
        return DB::transaction(function () use ($order, $nextStatus): Order {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            $currentStatus = $lockedOrder->status;

            if (! in_array($nextStatus, self::TRANSITIONS[$currentStatus] ?? [], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Perubahan status pesanan tidak diizinkan.',
                ]);
            }

            $items = $lockedOrder->items()->get();

            if ($nextStatus === 'confirmed') {
                $this->adjustReadyStock($items, decrement: true);
            } elseif ($nextStatus === 'cancelled' && in_array($currentStatus, ['confirmed', 'processing'], true)) {
                $this->adjustReadyStock($items, decrement: false);
            }

            $lockedOrder->update(['status' => $nextStatus]);

            return $lockedOrder->refresh();
        });
    }

    /**
     * @param  Collection<int, \App\Models\OrderItem>  $items
     */
    private function adjustReadyStock(Collection $items, bool $decrement): void
    {
        $quantities = $items
            ->where('availability', 'ready_stock')
            ->groupBy('product_id')
            ->map(fn (Collection $productItems) => $productItems->sum('quantity'));

        if ($quantities->isEmpty()) {
            return;
        }

        if ($quantities->keys()->contains(null)) {
            throw ValidationException::withMessages([
                'status' => 'Stok pesanan tidak dapat diverifikasi. Hubungi pengelola toko.',
            ]);
        }

        $products = Product::query()
            ->whereIn('id', $quantities->keys()->all())
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        if ($products->count() !== $quantities->count()) {
            throw ValidationException::withMessages([
                'status' => 'Ada produk pesanan yang tidak dapat ditemukan. Stok tidak diubah.',
            ]);
        }

        foreach ($quantities as $productId => $quantity) {
            $product = $products->get($productId);

            if ($decrement && $product->stock_quantity < $quantity) {
                throw ValidationException::withMessages([
                    'status' => 'Stok '.$product->name.' tidak mencukupi. Pesanan belum dikonfirmasi.',
                ]);
            }

            $product->update([
                'stock_quantity' => $decrement
                    ? $product->stock_quantity - $quantity
                    : $product->stock_quantity + $quantity,
            ]);
        }
    }
}

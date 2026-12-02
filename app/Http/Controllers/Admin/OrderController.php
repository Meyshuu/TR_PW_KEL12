<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(): View
    {
        return view('admin.orders.index', [
            'orders' => Order::query()->with('items')->latest()->paginate(15),
        ]);
    }

    public function show(Order $order): View
    {
        return view('admin.orders.show', [
            'order' => $order->load('items.customizations'),
        ]);
    }

    public function updateStatus(Request $request, Order $order, OrderStatusService $statusService): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'string', 'max:40'],
        ]);

        $statusService->transition($order, $data['status']);

        return redirect()->route('admin.orders.show', $order)->with('status', 'Status pesanan berhasil diperbarui.');
    }
}

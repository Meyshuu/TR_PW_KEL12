<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\StoreSetting;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'productCount' => Product::query()->count(),
            'activeProductCount' => Product::query()->where('is_active', true)->count(),
            'pendingOrderCount' => Order::query()->where('status', 'pending_confirmation')->count(),
            'whatsappNumber' => StoreSetting::valueFor('whatsapp_number'),
        ]);
    }
}

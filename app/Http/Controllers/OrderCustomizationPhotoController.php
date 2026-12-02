<?php

namespace App\Http\Controllers;

use App\Models\OrderItemCustomization;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderCustomizationPhotoController extends Controller
{
    public function __invoke(Request $request, OrderItemCustomization $customization): StreamedResponse
    {
        $customization->load('orderItem.order');
        $order = $customization->orderItem->order;
        $user = $request->user();

        abort_unless(
            $user->role === 'admin' || (int) $order->user_id === (int) $user->id,
            403,
        );
        abort_unless(Storage::disk('local')->exists($customization->reference_photo_path), 404);

        return Storage::disk('local')->response(
            $customization->reference_photo_path,
            headers: ['Cache-Control' => 'private, no-store'],
        );
    }
}

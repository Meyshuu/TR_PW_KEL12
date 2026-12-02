<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItemCustomization extends Model
{
    protected $fillable = [
        'unit_number',
        'description',
        'reference_photo_path',
    ];

    protected function casts(): array
    {
        return [
            'unit_number' => 'integer',
        ];
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'product_id',
        'product_name',
        'product_price',
        'product_image',
        'category_name',
        'qty',
        'price',
        'subtotal',
    ];

    protected $casts = [
        'product_price' => 'decimal:2',
        'price' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function displayName(): string
    {
        return $this->product_name ?: ($this->product?->name ?? 'Unknown item');
    }

    public function displayPrice(): float
    {
        return (float) ($this->product_price ?? $this->price);
    }
}

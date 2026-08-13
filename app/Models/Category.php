<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Category extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'icon', 'key', 'sort_order'];

    protected $appends = ['image_url'];

    public const DEFAULT_IMAGE_URL = 'https://cdn-icons-png.flaticon.com/512/3075/3075977.png';

    public const DEFAULT_IMAGE_URLS = [
        'burgers' => 'https://cdn-icons-png.flaticon.com/512/3075/3075977.png',
        'chicken' => 'https://cdn-icons-png.flaticon.com/512/1046/1046751.png',
        'rice' => 'https://cdn-icons-png.flaticon.com/512/4780/4780045.png',
        'drinks' => 'https://cdn-icons-png.flaticon.com/512/2405/2405506.png',
        'desserts' => 'https://cdn-icons-png.flaticon.com/512/3075/3075931.png',
        'happy_meal' => 'https://cdn-icons-png.flaticon.com/512/3081/3081985.png',
    ];

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function getImageUrlAttribute(): string
    {
        $icon = $this->attributes['icon'] ?? null;

        if (is_string($icon) && filter_var($icon, FILTER_VALIDATE_URL)) {
            return $icon;
        }

        if (is_string($icon) && str_starts_with($icon, '/uploads/')) {
            return $icon;
        }

        return self::DEFAULT_IMAGE_URLS[$this->key] ?? self::DEFAULT_IMAGE_URL;
    }
}

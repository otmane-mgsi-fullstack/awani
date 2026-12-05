<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ProductImage extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'position' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * URL publique de l'image (support des URLs de démo et des uploads).
     */
    public function url(): ?string
    {
        if (! $this->path) {
            return null;
        }

        if (Str::startsWith($this->path, ['http://', 'https://', '//'])) {
            return $this->path;
        }

        if (Str::startsWith($this->path, ['storage/', 'images/', 'admin-assets/'])) {
            return asset(ltrim($this->path, '/'));
        }

        return asset('storage/'.$this->path);
    }
}

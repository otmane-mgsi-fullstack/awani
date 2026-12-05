<?php

namespace App\Exceptions;

use App\Models\Product;
use RuntimeException;

class InsufficientStockException extends RuntimeException
{
    public function __construct(
        public readonly Product $product,
        public readonly int $requested,
        public readonly int $available
    ) {
        parent::__construct(
            'Stock insuffisant pour « '.$product->name.' » : '.$available.' unité(s) disponible(s), '.$requested.' demandée(s).'
        );
    }
}

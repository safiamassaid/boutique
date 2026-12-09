<?php

namespace App\Exceptions;

use RuntimeException;

/** Levée quand il ne reste plus assez d'exemplaires d'un produit au moment de commander. */
class OutOfStock extends RuntimeException
{
    public function __construct(public readonly int $productId)
    {
        parent::__construct("Stock insuffisant pour le produit $productId.");
    }
}

<?php

namespace App\Contracts;

interface ProductProviderInterface
{
    public function platform(): string;

    public function getNormalizedPrice(array $product): array;
}

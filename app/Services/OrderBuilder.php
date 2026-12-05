<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Validation\ValidationException;

/**
 * Builds the cart lines of an order from trusted data only.
 *
 * Callers pass what the client wants (product id, quantity, unit). Names, packing, unit
 * sizes and prices are always re-read from the database, so a tampered client payload can
 * never change what the customer is charged.
 */
class OrderBuilder
{
    public const MAX_QTY = 10000;

    /** Prices from the trade rate (PTR) - used by the retailer / MR / salesman apps. */
    public const CHANNEL_TRADE = 'trade';

    /**
     * @param  array<int, array<string, mixed>>  $items  each: id|product_id, qty|quantity, unit?
     * @return array{cart: array<int, array<string, mixed>>, total: float}
     *
     * @throws ValidationException
     */
    public function build(array $items): array
    {
        if (empty($items)) {
            throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
        }

        $requested = [];
        foreach ($items as $index => $item) {
            $id = is_array($item) ? ($item['product_id'] ?? $item['id'] ?? null) : null;
            $qty = is_array($item) ? ($item['qty'] ?? $item['quantity'] ?? null) : null;

            if (!is_numeric($id) || !is_numeric($qty) || (int) $qty < 1 || (int) $qty > self::MAX_QTY) {
                throw ValidationException::withMessages([
                    "cart.{$index}" => 'Each item needs a valid product and a quantity between 1 and ' . self::MAX_QTY . '.',
                ]);
            }

            $requested[] = [
                'id'   => (int) $id,
                'qty'  => (int) $qty,
                'unit' => isset($item['unit']) ? (string) $item['unit'] : null,
            ];
        }

        $products = Product::with('company')
            ->whereIn('id', collect($requested)->pluck('id')->unique())
            ->get()
            ->keyBy('id');

        $cart = [];
        $total = 0.0;

        foreach ($requested as $index => $line) {
            /** @var Product|null $product */
            $product = $products->get($line['id']);

            if (!$product || !$product->is_active) {
                throw ValidationException::withMessages([
                    "cart.{$index}" => 'One of the items in your cart is no longer available.',
                ]);
            }

            $unit = $this->resolveUnit($product, $line['unit']);
            if ($unit === null) {
                throw ValidationException::withMessages([
                    "cart.{$index}" => "{$product->name} cannot be ordered in that unit. Allowed: " . implode(', ', $product->allowedUnits()) . '.',
                ]);
            }

            $base = (float) ($product->ptr > 0 ? $product->ptr : $product->mrp);
            $price = round($base * $product->unitFactor($unit), 2);
            $subtotal = round($price * $line['qty'], 2);
            $total += $subtotal;

            $cart[] = [
                'id'           => $product->id,
                'product_id'   => $product->id,
                'name'         => $product->name,
                'packing'      => $product->packing ?? '',
                'unit'         => $unit,
                'qty'          => $line['qty'],
                'price'        => $price,
                'subtotal'     => $subtotal,
                'product_type' => $product->product_type,
            ];
        }

        return ['cart' => $cart, 'total' => round($total, 2)];
    }

    /**
     * Case-insensitive unit match; blank means the product's default unit. Null = not allowed.
     */
    private function resolveUnit(Product $product, ?string $requested): ?string
    {
        $requested = trim((string) $requested);
        if ($requested === '') {
            return $product->defaultUnit();
        }

        $allowedUnits = $product->allowedUnits();
        foreach ($allowedUnits as $allowed) {
            if (strcasecmp($allowed, $requested) === 0) {
                return $allowed;
            }
        }

        // Older app versions only know Box / Strip: translate to the product's own units.
        $alias = [
            'box'   => ['Box', 'Bulk'],
            'bulk'  => ['Box', 'Bulk'],
            'strip' => ['Strip', 'Piece'],
            'piece' => ['Strip', 'Piece'],
        ][strtolower($requested)] ?? [];

        foreach ($alias as $candidate) {
            if (in_array($candidate, $allowedUnits, true)) {
                return $candidate;
            }
        }

        // A home-care product with no bulk pack still accepts "Box" as one piece.
        if (strtolower($requested) === 'box' && in_array('Piece', $allowedUnits, true)) {
            return 'Piece';
        }

        return null;
    }
}

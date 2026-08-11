<?php

declare(strict_types=1);

namespace App\Services\Stock;

use App\Repositories\ProductRepository;
use App\Repositories\StockMovementRepository;
use RuntimeException;

final class StockService
{
    public function __construct(
        private readonly ProductRepository $products,
        private readonly StockMovementRepository $movements,
    ) {
    }

    /** Usado na finalizacao do pedido - sempre registra a saida no historico. */
    public function decrementForOrder(int $productId, int $quantity, ?string $note = null): void
    {
        $product = $this->products->find($productId);

        if (!$product || !$product['manage_stock']) {
            return;
        }

        $before = (int) $product['stock_quantity'];
        $after = max(0, $before - $quantity);

        $this->products->decrementStock($productId, $quantity);
        $this->movements->log($productId, 'saida', $quantity, $before, $after, null, $note);
    }

    /** Ajuste manual feito pelo administrador (entrada, saida ou correcao). */
    public function adjust(int $productId, string $type, int $quantity, ?int $adminUserId, ?string $note): void
    {
        if (!in_array($type, ['entrada', 'saida', 'ajuste'], true)) {
            throw new RuntimeException('Tipo de movimentação inválido.');
        }

        $product = $this->products->find($productId);
        if (!$product) {
            throw new RuntimeException('Produto não encontrado.');
        }

        $before = (int) $product['stock_quantity'];

        $after = match ($type) {
            'entrada' => $before + abs($quantity),
            'saida' => max(0, $before - abs($quantity)),
            'ajuste' => max(0, $quantity),
        };

        $delta = $after - $before;

        $this->products->setStock($productId, $after);
        $this->movements->log($productId, $type, abs($delta), $before, $after, $adminUserId, $note);
    }
}

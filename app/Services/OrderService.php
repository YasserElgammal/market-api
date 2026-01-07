<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Repositories\OrderRepository;
use Illuminate\Support\Facades\DB;
use App\Exceptions\OrderException;

class OrderService
{
    public function __construct(
        protected OrderRepository $orderRepository
    ) {}

    public function createOrder($user, array $data): Order
    {
        return DB::transaction(function () use ($user, $data) {
            $items = $data['items'] ?? [];

            [$itemsToInsert, $totalAmount] = $this->prepareOrderItemsAndTotal($items);

            $order = $this->orderRepository->create([
                'user_id'       => $user->id,
                'total_amount'  => $totalAmount,
                'status'        => OrderStatus::PENDING->value,
                'currency'      => 'EGP',
            ]);

            $this->attachOrderId($itemsToInsert, $order->id);

            $order->items()->insert($itemsToInsert);

            $this->bulkAdjustStock($items, 'decrement');

            return $order->load('items');
        });
    }

    public function updateOrder(Order $order, array $data): Order
    {
        return DB::transaction(function () use ($order, $data) {
            if ($order->status !== OrderStatus::PENDING->value) {
                throw new OrderException('Only pending orders can be updated.');
            }

            if (! isset($data['items'])) {
                $this->orderRepository->update($order, $data);

                return $order->refresh()->load('items');
            }

            $newItems = $data['items'];

            // Revert old items stock
            $oldItems = $order->items->map(fn($i) => [
                'product_id' => (int) $i->product_id,
                'quantity'   => (int) $i->quantity,
            ])->all();

            if (! empty($oldItems)) {
                $this->bulkAdjustStock($oldItems, 'increment');
            }

            // Delete Old Items
            $order->items()->delete();

            // Prepare New Items
            [$itemsToInsert, $totalAmount] = $this->prepareOrderItemsAndTotal($newItems, $order->id);

            // Adjust New Items Stock
            $this->bulkAdjustStock($newItems, 'decrement');

            // Insert New Items
            $order->items()->insert($itemsToInsert);

            // Update Order Total Amount
            $data['total_amount'] = $totalAmount;
            $this->orderRepository->update($order, $data);

            return $order->refresh()->load('items');
        });
    }

    public function deleteOrder(Order $order): bool
    {
        if ($order->payments()->exists()) {
            throw new OrderException('Cannot delete order with existing payments.');
        }

        return (bool) $this->orderRepository->delete($order);
    }

    public function listOrders(array $filters)
    {
        return $this->orderRepository->getAll($filters);
    }

    public function getOrder($id)
    {
        return $this->orderRepository->find($id);
    }


    /**
     * Fetch products with row locks, validate stock, calculate total,
     * and build order_items rows ready for insert.
     *
     * @param array<int, array{product_id:int, quantity:int}> $items
     * @return array{0: array<int, array<string, mixed>>, 1: float}
     */
    protected function prepareOrderItemsAndTotal(array $items, ?int $orderId = null): array
    {
        $productIds = array_values(array_unique(array_map(fn($i) => (int) $i['product_id'], $items)));

        $products = Product::query()
            ->whereIn('id', $productIds)
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $totalAmount = 0.0;
        $now = now();
        $rows = [];

        foreach ($items as $item) {
            $productId = (int) $item['product_id'];
            $qty = (int) $item['quantity'];

            /** @var Product|null $product */
            $product = $products->get($productId);

            if (! $product) {
                throw new OrderException("Product not found: {$productId}");
            }

            if ((int) $product->stock < $qty) {
                throw new OrderException("Insufficient stock for product: {$product->name}");
            }

            $price = (float) $product->price;
            $totalAmount += $qty * $price;

            $rows[] = [
                'order_id'      => $orderId,
                'product_id'    => $product->id,
                'product_name'  => $product->name,
                'quantity'      => $qty,
                'price'         => $price,
                'created_at'    => $now,
                'updated_at'    => $now,
            ];
        }

        return [$rows, $totalAmount];
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    protected function attachOrderId(array &$rows, int $orderId): void
    {
        foreach ($rows as &$row) {
            $row['order_id'] = $orderId;
        }
    }

    /**
     * Adjust stock for multiple products in a single query using CASE WHEN.
     *
     * @param array<int, array{product_id:int, quantity:int}> $items
     */
    protected function bulkAdjustStock(array $items, string $mode): void
    {
        if (empty($items)) {
            return;
        }

        if (! in_array($mode, ['increment', 'decrement'], true)) {
            throw new OrderException('Invalid stock adjust mode.');
        }

        $ids = [];
        $cases = [];

        foreach ($items as $item) {
            $id = (int) $item['product_id'];
            $qty = (int) $item['quantity'];

            $ids[] = $id;

            if ($mode === 'decrement') {
                $cases[] = "WHEN {$id} THEN stock - {$qty}";
            } else {
                $cases[] = "WHEN {$id} THEN stock + {$qty}";
            }
        }

        $ids = array_values(array_unique($ids));
        $caseSql = implode(' ', $cases);

        Product::query()
            ->whereIn('id', $ids)
            ->update([
                'stock' => DB::raw("CASE id {$caseSql} ELSE stock END"),
            ]);
    }
}

<?php

namespace App\Repositories;

use App\Models\Order;

class OrderRepository
{
    public function create(array $data)
    {
        return Order::create($data);
    }

    public function find($id)
    {
        return Order::with('items')->find($id); // Eager load items
    }

    public function update(Order $order, array $data)
    {
        $order->update($data);

        return $order;
    }

    public function delete(Order $order)
    {
        return $order->delete();
    }

    public function getAll($filters = [], $perPage = 10)
    {
        $query = Order::with('items');

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        // Add more filters as needed

        return $query->paginate($perPage);
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderRequest;
use App\Http\Resources\OrderResource;
use App\Services\OrderService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrderController extends Controller
{
    use ApiResponse;

    protected $orderService;

    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
        // Middleware should be applied in routes or here.
        // Assuming route group 'jwt.auth' or similar.
    }

    public function index(Request $request)
    {
        $filters = $request->only(['status']);
        $orders = $this->orderService->listOrders($filters);

        return $this->successReponse('Orders retrieved successfully', OrderResource::collection($orders));
    }

    public function store(StoreOrderRequest $request)
    {
        try {
            $order = $this->orderService->createOrder(Auth::user(), $request->validated());

            return $this->successReponse('Order created successfully', OrderResource::make($order));
        } catch (\Exception $e) {
            return $this->failResponse($e->getMessage(), null, 500);
        }
    }

    public function show($id)
    {
        $order = $this->orderService->getOrder($id);

        if (! $order) {
            return $this->failResponse('Order not found', null, 404);
        }

        return $this->successReponse('Order retrieved successfully', OrderResource::make($order));
    }

    public function update(UpdateOrderRequest $request, $id)
    {
        $order = $this->orderService->getOrder($id);

        if (! $order) {
            return $this->failResponse('Order not found', null, 404);
        }

        // Add specific validation logic here or Request class
        $order = $this->orderService->updateOrder($order, $request->all());

        return $this->successReponse('Order updated successfully', OrderResource::make($order));
    }

    public function destroy($id)
    {
        $order = $this->orderService->getOrder($id);

        if (! $order) {
            return $this->failResponse('Order not found', null, 404);
        }

        try {
            $this->orderService->deleteOrder($order);

            return $this->successReponse('Order deleted successfully');
        } catch (\Exception $e) {
            return $this->failResponse($e->getMessage());
        }
    }
}

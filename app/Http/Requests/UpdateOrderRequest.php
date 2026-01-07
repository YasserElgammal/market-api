<?php

namespace App\Http\Requests;

class UpdateOrderRequest extends BaseApiRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'items' => 'sometimes|array|min:1',
            'items.*.product_id' => 'required|integer|exists:products,id|distinct',
            'items.*.quantity' => 'required|integer|min:1',
        ];
    }
}

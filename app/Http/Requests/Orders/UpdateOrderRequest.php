<?php

namespace App\Http\Requests\Orders;

use App\Models\Order;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * The kitchen moves an order along (`status`) or records payment (`paid`,
 * optionally with how it was paid).
 */
class UpdateOrderRequest extends FormRequest
{
    /**
     * Whoever manages the order's kitchen (OrderPolicy::update()).
     */
    public function authorize(): bool
    {
        return $this->user()
            ->can("update", $this->order());
    }

    public function order(): Order
    {
        return once(fn () => Order::query()
            ->with("kitchen")
            ->findOrFail($this->route("order")));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            "status" => ["required_without:paid", Rule::in(Order::STATUSES)],
            "paid" => ["required_without:status", "boolean"],
            "paymentMethod" => ["nullable", Rule::in(Order::PAYMENT_METHODS)],
        ];
    }

    /**
     * Orders only move forward: pending → preparing → out for delivery →
     * delivered, or cancelled before they leave the kitchen.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function(Validator $validator): void {
                if (! $this->filled("status") || $validator->errors()->has("status")) {
                    return;
                }

                if (! $this->order()->canMoveTo($this->input("status"))) {
                    $validator->errors()->add("status", str($this->order()->status)
                        ->replace("_", " ")
                        ->prepend("An order that's ")
                        ->append(" can't be marked ", str_replace("_", " ", $this->input("status")), ".")
                        ->toString());
                }
            },
        ];
    }
}

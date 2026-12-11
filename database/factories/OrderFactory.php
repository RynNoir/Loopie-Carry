<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\ProductType;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'LC-'.now()->format('ymd').'-'.fake()->unique()->numerify('####'),
            'guest_name' => fake()->name(),
            'guest_phone' => '081200000000',
            'type' => ProductType::Preorder,
            'subtotal' => 100000,
            'shipping_cost' => 16000,
            'total' => 116000,
            'dp_amount' => 50000,
            'remaining_amount' => 66000,
            'status' => OrderStatus::MenungguDp,
        ];
    }
}

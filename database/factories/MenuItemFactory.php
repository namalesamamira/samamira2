<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class MenuItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'label' => fake()->word(),
            'type' => 'url',
            'url' => '/'.fake()->slug(),
            'sort_order' => 0,
        ];
    }
}

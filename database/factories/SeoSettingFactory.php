<?php

namespace Database\Factories;

use App\Enums\SeoPage;
use App\Models\SeoSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SeoSetting>
 */
class SeoSettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'page' => fake()->randomElement(SeoPage::cases())->value,
            'title' => fake()->sentence(4),
            'description' => fake()->sentence(12),
        ];
    }
}

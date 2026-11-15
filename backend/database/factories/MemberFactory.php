<?php

namespace Database\Factories;

use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Member> */
class MemberFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'member_number' => 'AGT-'.fake()->unique()->numberBetween(1000, 9999),
            'phone' => fake()->numerify('08##########'),
            'address' => fake()->address(),
            'status' => Member::STATUS_ACTIVE,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['status' => Member::STATUS_INACTIVE]);
    }
}

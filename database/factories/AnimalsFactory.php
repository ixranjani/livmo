<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Animal>
 */
class AnimalsFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'farm_id' => 1, // Generate a random name
            'group_id' => $this->faker->randomElement([1, 2,3]), // Randomly pick a status
            'rfid'=>$this->faker->regexify('[A-F0-9]{24}'),
            'ref_no'=> $this->faker->regexify('REF[0-9]{8}'),
            'u_ref_no'=> $this->faker->regexify('REF[0-9]{8}'),
            'gender'=>'male',
            'age'=>10,
            'bread_type'=>"M",
            'created_by'=>1,
            // Add other fields as necessary
        ];
    }
}

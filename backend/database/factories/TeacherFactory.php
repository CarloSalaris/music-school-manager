<?php

namespace Database\Factories;

use App\Models\Teacher;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Teacher>
 */
class TeacherFactory extends Factory
{
    public function definition(): array
    {
        $nome = $this->faker->firstName();
        // Faker's it_IT list has "D'angelo" and "De rosa": capitalize every part
        $cognome = ucwords($this->faker->lastName(), " '");

        return [
            'nome' => $nome,
            'cognome' => $cognome,
            'email' => Str::slug($nome, '').'.'.Str::slug($cognome, '').'@example.com',
            'telefono' => '3'.$this->faker->numerify('## ### ####'),
        ];
    }
}

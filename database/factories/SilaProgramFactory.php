<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class SilaProgramFactory extends Factory
{
    public function definition()
    {
        return [
            'date' => $this->faker->dateTimeBetween('-30 days'),
            'tawasul_parents' => $this->faker->numberBetween(0, 1),
            'siwak' => $this->faker->numberBetween(0, 1),
            'iqam_salah' => $this->faker->numberBetween(0, 5),
            'doaa_abi_dardaa' => $this->faker->numberBetween(0, 1),
            'athkar_salah' => $this->faker->numberBetween(0, 5),
            'aafat_lisan' => $this->faker->numberBetween(0, 1),
            'salah_in_mubah' => $this->faker->numberBetween(0, 5),
            'salah_in_time' => $this->faker->numberBetween(0, 5),
            'qadaa_hajat_alakh' => $this->faker->numberBetween(0, 1),
            'ibtisama' => $this->faker->numberBetween(0, 1),
            'drink_sitting' => $this->faker->numberBetween(0, 1),
            'mukuth' => $this->faker->numberBetween(0, 1),
            'ayat_kursi' => $this->faker->numberBetween(0, 5),
            'thanks' => $this->faker->numberBetween(0, 1),
            'doaa_tawajoh' => $this->faker->numberBetween(0, 5),
            'salam' => $this->faker->numberBetween(0, 1),
            'istishfaa' => $this->faker->numberBetween(0, 1),
            'aadab_tarik' => $this->faker->numberBetween(0, 1),
            'isbagh_wodoo' => $this->faker->numberBetween(0, 1),
            'basmalah' => $this->faker->numberBetween(0, 1),
            'keep_in_wodoo' => $this->faker->numberBetween(0, 1),
            'bir_parents' => $this->faker->numberBetween(0, 1),
            'tahleel' => $this->faker->numberBetween(0, 1),
            'sleep_sunan' => $this->faker->numberBetween(0, 1),
            'taridat' => $this->faker->numberBetween(0, 1),
            'jumaa_tabkeer' => $this->faker->numberBetween(0, 1) / 4,
            'jumaa_kahef' => $this->faker->numberBetween(0, 1) / 4,
            'jumaa_ightisal' => $this->faker->numberBetween(0, 1) / 4,
            'jumaa_salah_nabi' => $this->faker->numberBetween(0, 1) / 4,
        ];
    }
}

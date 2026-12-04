<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Catálogos sempre; dados de demonstração só em desenvolvimento local.
     */
    public function run(): void
    {
        $this->call(CatalogoSeeder::class);

        if (app()->environment('local')) {
            $this->call(DemoSeeder::class);
        }
    }
}

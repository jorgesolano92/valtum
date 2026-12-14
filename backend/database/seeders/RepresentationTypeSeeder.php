<?php

namespace Database\Seeders;

use App\Models\RepresentationType;
use Illuminate\Database\Seeder;

class RepresentationTypeSeeder extends Seeder
{
    public function run(): void
    {
        RepresentationType::updateOrCreate(['id' => 1], ['name' => 'Individual']);
        RepresentationType::updateOrCreate(['id' => 2], ['name' => 'Empresa']);
    }
}
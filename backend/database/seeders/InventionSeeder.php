<?php

namespace Database\Seeders;

use App\Models\Invention;
use Illuminate\Database\Seeder;

class InventionSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('data/inventions.json');
        $inventions = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        foreach ($inventions as $data) {
            Invention::updateOrCreate(['id' => $data['id']], $data);
        }
    }
}
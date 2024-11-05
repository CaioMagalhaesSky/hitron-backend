<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AmbientTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('ambient_type')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $data = [
            1 => ['name' => 'Home', 'label' => 'Casa', 'type' => 'home', 'default' => true],
            2 => ['name' => 'Office', 'label' => 'Escritório', 'type' => 'office', 'default' => false],
        ];

        foreach ($data as $id => $row) {
            DB::table('ambient_type')->insert([
                'id' => $id,
                'name' => $row['name'],
                'label' => $row['label'],
                'type' => $row['type'],
                'default' => $row['default'],
                'created_at' => now(),
                'updated_at' => now()
            ]);
        }
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DeviceStatusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('device_status')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $data = [
            1 => ['device_type_id' => 1, 'name' => 'Aberto', 'status' => '-1'],
            2 => ['device_type_id' => 1, 'name' => 'Fechado', 'status' => '1'],
            3 => ['device_type_id' => 1, 'name' => 'Em curso/Parado', 'status' => '0'],
            4 => ['device_type_id' => 1, 'name' => 'Social', 'status' => '2'],
           
            5 => ['device_type_id' => 2, 'name' => 'Em curso/Parado', 'status' => '0'],
            6 => ['device_type_id' => 2, 'name' => 'Fechado', 'status' => '1'],
            7 => ['device_type_id' => 2, 'name' => 'Aberto', 'status' => '0'],

            8 => ['device_type_id' => 3, 'name' => 'Ligado', 'status' => '-1'],
            9 => ['device_type_id' => 3, 'name' => 'Desligado', 'status' => '0'],
        ];

        foreach ($data as $id => $row) {
            DB::table('device_status')->insert([
                'id' => $id,
                'device_type_id' => $row['device_type_id'],
                'name' => $row['name'],
                'status' => $row['status'],
                'created_at' => now(),
                'updated_at' => now()
            ]);
        }
    }
}

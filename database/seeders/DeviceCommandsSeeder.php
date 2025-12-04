<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DeviceCommandsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('device_commands')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $data = [
            1 => ['device_type_id' => 1, 'name' => 'Abrir', 'command' => 'PE1'],
            2 => ['device_type_id' => 1, 'name' => 'Fechar', 'command' => 'PE2'],
            3 => ['device_type_id' => 1, 'name' => 'Parar', 'command' => 'PE3'],
            4 => ['device_type_id' => 2, 'name' => 'Abrir/Fechar/Parar', 'command' => 'GP1'],
            5 => ['device_type_id' => 3, 'name' => 'Ligar/Desligar', 'command' => 'GP1'],
        ];

        foreach ($data as $id => $row) {
            DB::table('device_commands')->insert([
                'id' => $id,
                'device_type_id' => $row['device_type_id'],
                'name' => $row['name'],
                'command' => $row['command'],

                'created_at' => now(),
                'updated_at' => now()
            ]);
        }
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DeviceStateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('device_state')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $data = [
            1 => ['name' => 'Ativo', 'status' => 'active'],
            2 => ['name' => 'Bloqueado', 'status' => 'blocked'],
            3 => ['name' => 'Pending', 'status' => 'pending'],
            4 => ['name' => 'Excluído', 'status' => 'deleted'],
        ];

        foreach ($data as $id => $row) {
            DB::table('device_state')->insert([
                'id' => $id,
                'name' => $row['name'],
                'status' => $row['status'],
                'created_at' => now(),
                'updated_at' => now()
            ]);
        }
    }
}

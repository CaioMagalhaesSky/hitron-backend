<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AmbientStatusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('ambient_status')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $data = [
            1 => ['name' => 'Ativo', 'status' => 'active'],
            2 => ['name' => 'Bloqueado', 'status' => 'blocked'],
            3 => ['name' => 'Excluído', 'status' => 'deleted'],
        ];

        foreach ($data as $id => $row) {
            DB::table('ambient_status')->insert([
                'id' => $id,
                'name' => $row['name'],
                'status' => $row['status'],
                'created_at' => now(),
                'updated_at' => now()
            ]);
        }
    }
}

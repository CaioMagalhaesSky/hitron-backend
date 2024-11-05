<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ContactStatusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */

    public function run()
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('contact_status')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $data = [
            1 => ['name' => 'Ativo', 'status' => 1],
            2 => ['name' => 'Pendente', 'status' => 2],
            3 => ['name' => 'Excluído', 'status' => 3],

        ];

        foreach ($data as $id => $row) {
            DB::table('contact_status')->insert([
                'id' => $id,
                'name' => $row['name'],
                'status' => $row['status'],
                'created_at' => now(),
                'updated_at' => now()
            ]);
        }
    }
}

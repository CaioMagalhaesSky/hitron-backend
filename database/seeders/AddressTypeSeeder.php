<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AddressTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('address_type')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');


        $data = [
            1 => [
                'name' => 'Escritório',
                'default' => true
            ],
            2 => [
                'name' => 'Casa',
                'default' => false
            ]
        ];

        foreach ($data as $id => $row) {
            DB::table('address_type')->insert([
                'id' => $id, 
                'name' => $row['name'], 
                'default' => $row['default'], 

                'created_at' => now(),
                'updated_at' => now()
            ]);
        }
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OrganizationStatusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('organization_status')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');


        $data = [
            1 => [
                'name' => 'Ativo',
                'color' => '#75AB38',
                'icon' => 'check',
                'default' => true,
                'list' => true,
                'default_status_delete' => false
            ],
            2 => [
                'name' => 'Excluído',
                'color' => '#F25B5B',
                'icon' => 'remove',
                'default' => false,
                'list' => false,
                'default_status_delete' => true
            ],
            
        ];

        foreach ($data as $id => $row) {
            DB::table('organization_status')->insert([
                'id' => $id, 
                'name' => $row['name'], 
                'color' => $row['color'], 
                'icon' => $row['icon'], 
                'default' => $row['default'], 
                'list' => $row['list'], 
                'default_status_delete' => $row['default_status_delete'],
                'created_at' => now(),
                'updated_at' => now()
            ]);
        }
    }
}

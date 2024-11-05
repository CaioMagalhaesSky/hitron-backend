<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OrganizationConfigurationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('organization_configuration')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');


        $data = [
            1 => [
                'organization_id' => 1,
                'configuration' => [
                    'logo' => '',
                    'color' => '',
                    'rounded' => true
                ]
            ]
        ];

        foreach ($data as $id => $row) {
            DB::table('organization_configuration')->insert([
                'id' => $id, 
                'organization_id' => $row['organization_id'], 
                'configuration' => json_encode($row['configuration']), 
                'active' => true,
                'created_at' => now(),
                'updated_at' => now()
            ]);
        }
    }
}

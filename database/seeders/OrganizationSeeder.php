<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OrganizationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('organizations')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');


        $data = [
            1 => [
                'social_name' => 'Acapu Informática',
                'surname' => 'Acapu',
                'taxid' => '00.000.000/0000-00',
                'ie' => '000.000.000.000',
                'im' => '000.000.000.000',
                'email' => 'admin@acapu.com.br',
                'site' => 'https://acapu.com.br',
                'organization_type_id' => 1
            ]
        ];

        foreach ($data as $id => $row) {
            DB::table('organizations')->insert([
                'id' => $id, 
                'social_name' => $row['social_name'], 
                'surname' => $row['surname'], 
                'taxid' => $row['taxid'], 
                'ie' => $row['ie'], 
                'im' => $row['im'], 
                'email' => $row['email'], 
                'site' => $row['site'], 
                'organization_type_id' => $row['organization_type_id'], 

                'created_at' => now(),
                'updated_at' => now()
            ]);
        }
    }
}

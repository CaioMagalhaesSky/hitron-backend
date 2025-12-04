<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UsersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('users')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');


        $data = [
            1 => [
                'name' => 'Administrador',
                'email' => 'admin@onlyone.com.br',
                'password' =>  Hash::make('060317Chanel@@'),
                'avatar' => '',
                'status' => 'Approved',
                'role' => 'Master'
            ]
        ];

        foreach ($data as $id => $row) {
            DB::table('users')->insert([
                'id' => $id, 
                'name' => $row['name'], 
                'email' => $row['email'], 
                'password' => $row['password'], 
                'avatar' => $row['avatar'], 
                'status' => $row['status'], 
                'role' => $row['role'], 
                'created_at' => now(),
                'updated_at' => now()
            ]);
        }
    }
}

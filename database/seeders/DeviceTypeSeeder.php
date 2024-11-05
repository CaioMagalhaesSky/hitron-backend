<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DeviceTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('device_type')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');


        $data = [
            1 => [
                'name' => 'Portão de Enrolar',
                'default' => false,
                'icon' => 'directions-car',
                'color' => 'cyan.700'
            ],
            2 => [
                'name' => 'Portão Automático',
                'default' => false,
                'icon' => 'directions-car',
                'color' => 'teal.600'
            ],
            3 => [
                'name' => 'Automação 1 Canal',
                'default' => false,
                'icon' => 'offline-bolt',
                'color' => 'yellow.400'
            ],
            4 => [
                'name' => 'Automação 6 Canais',
                'default' => false,
                'icon' => 'offline-bolt',
                'color' => 'secondary.500'
            ],
            5 => [
                'name' => 'Automação 6x2 Canais',
                'default' => false,
                'icon' => 'offline-bolt',
                'color' => 'tertiary.300'
            ],
            6 => [
                'name' => 'Automação 12 Canais',
                'default' => false,
                'icon' => 'offline-bolt',
                'color' => 'success.500'
            ],
            7 => [
                'name' => 'Controlador de Nível',
                'default' => false,
                'icon' => 'local-drink',
                'color' => 'info.500'
            ],
            8 => [
                'name' => 'Controlador de Nível c/ Temperatura',
                'default' => false,
                'icon' => 'contactless',
                'color' => 'rose.400'
            ],
            9 => [
                'name' => 'Controlador de Temperatura',
                'default' => false,
                'icon' => 'device-thermostat',
                'color' => 'fuchsia.300'
            ],
            10 => [
                'name' => 'Seletividade',
                'default' => false,
                'icon' => 'charging-station',
                'color' => 'violet.500'
            ],
        ];

        foreach ($data as $id => $row) {
            DB::table('device_type')->insert([
                'id' => $id,
                'name' => $row['name'],
                'default' => $row['default'],
                'icon' => $row['icon'],
                'color' => $row['color'],

                'created_at' => now(),
                'updated_at' => now()
            ]);
        }
    }
}

<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {

        $this->call(EmailTypeSeeder::class);
        $this->call(AddressTypeSeeder::class);
        $this->call(PhoneTypeSeeder::class);
        $this->call(OrganizationStatusSeeder::class);
        $this->call(OrganizationTypeSeeder::class);
        $this->call(OrganizationSeeder::class);
        $this->call(OrganizationConfigurationSeeder::class);
        // $this->call(UsersSeeder::class);
        $this->call(DeviceTypeSeeder::class);
        $this->call(DeviceCommandsSeeder::class);
        $this->call(DeviceStatusSeeder::class);
        $this->call(DeviceStateSeeder::class);
        $this->call(AmbientStatusSeeder ::class);
        $this->call(AmbientTypeSeeder ::class);
        $this->call(ContactStatusSeeder ::class);
        
    }
}

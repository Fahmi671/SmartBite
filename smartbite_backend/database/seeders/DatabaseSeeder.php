<?php

namespace Database\Seeders;

use App\Models\KitchenStaff;
use App\Models\Manager;
use App\Models\User;
use App\Models\Waiter;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed one test account per role — password is "password123" for all three.
     */
    public function run(): void
    {
        $manager = User::firstOrCreate(['User_ID' => 'M001'], [
            'User_FullName' => 'Test Manager',
            'User_PhoneNumber' => '0100000001',
            'User_Password' => 'password123',
            'User_Role' => 'Manager',
            'User_Status' => 'Active',
        ]);
        Manager::firstOrCreate(['User_ID' => $manager->User_ID], ['IsOwner' => true]);

        $waiter = User::firstOrCreate(['User_ID' => 'W001'], [
            'User_FullName' => 'Test Waiter',
            'User_PhoneNumber' => '0100000002',
            'User_Password' => 'password123',
            'User_Role' => 'Waiter',
            'User_Status' => 'Active',
        ]);
        Waiter::firstOrCreate(['User_ID' => $waiter->User_ID], ['EmploymentType' => 'Full-Time']);

        $kitchen = User::firstOrCreate(['User_ID' => 'K001'], [
            'User_FullName' => 'Test Kitchen Staff',
            'User_PhoneNumber' => '0100000003',
            'User_Password' => 'password123',
            'User_Role' => 'KitchenStaff',
            'User_Status' => 'Active',
        ]);
        KitchenStaff::firstOrCreate(['User_ID' => $kitchen->User_ID], ['StationType' => 'Cooking']);
    }
}

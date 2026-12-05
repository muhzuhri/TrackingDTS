<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\Payment;
use App\Models\ShipmentHistory;
use Carbon\Carbon;

class ShipmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Buat User CS, Admin, Manager jika belum ada
        $csUser = User::updateOrCreate(
            ['username' => 'zuhri'],
            [
                'name' => 'Muh. Zuhri Mubarak',
                'email' => 'zuhri@gmail.com',
                'password' => Hash::make('password123'),
                'role' => 'cs',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['username' => 'ridho'],
            [
                'name' => 'Ridho Kurnia',
                'email' => 'ridho@gmail.com',
                'password' => Hash::make('password123'),
                'role' => 'admin',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['username' => 'ello'],
            [
                'name' => 'ello',
                'email' => 'ello@gmail.com',
                'password' => Hash::make('password123'),
                'role' => 'manager',
                'is_active' => true,
            ]
        );

        
    }
}

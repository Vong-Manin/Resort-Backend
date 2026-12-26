<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SeaBreezeSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Users (Owner & Admin)
        DB::table('users')->insert([
            [
                'name' => 'Resort Owner',
                'email' => 'owner@gmail.com',
                'password' => Hash::make('123456'),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Front Desk Admin',
                'email' => 'admin@gmail.com',
                'password' => Hash::make('123456'),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // 2. Rooms
        DB::table('rooms')->insert([
            [
                'code' => 'V-101',
                'name' => 'Oceanfront Horizon Villa',
                'category' => 'VIP',
                'price_per_night' => 320.00,
                'capacity' => 2,
                'status' => 'Occupied',
                'description' => 'Private plunge pool overlooking Kep bay.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'V-102',
                'name' => 'Private Plunge Pool Villa',
                'category' => 'Villa',
                'price_per_night' => 260.00,
                'capacity' => 2,
                'status' => 'Occupied',
                'description' => 'Secluded garden villa with private pool.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'S-201',
                'name' => 'Cliffside Sunset Suite',
                'category' => 'Suite',
                'price_per_night' => 180.00,
                'capacity' => 2,
                'status' => 'Available',
                'description' => 'Panoramic sunset views with balcony.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // 3. Guest Requests
        DB::table('guest_requests')->insert([
            [
                'request_code' => 'REQ-1',
                'room_code' => 'V-102',
                'guest_name' => 'Claire Moreau',
                'department' => 'Housekeeping',
                'priority' => 'Urgent',
                'message' => 'Extra hypoallergenic pillows & fresh pool towels',
                'assigned_to' => 'Bopha N.',
                'status' => 'Open',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'request_code' => 'REQ-2',
                'room_code' => 'V-101',
                'guest_name' => 'Sophea Sok',
                'department' => 'Front Desk',
                'priority' => 'High',
                'message' => 'Confirm airport SUV pickup time for Dec 16',
                'assigned_to' => 'Rathana K.',
                'status' => 'In Progress',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'request_code' => 'REQ-3',
                'room_code' => 'S-201',
                'guest_name' => 'David Chen',
                'department' => 'F&B',
                'priority' => 'Normal',
                'message' => 'Chilled coconut water & Kampot fruit basket',
                'assigned_to' => 'Vichea M.',
                'status' => 'Open',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // 4. Expenses
        DB::table('expenses')->insert([
            [
                'expense_date' => '2026-12-15',
                'title' => 'Fresh Kep Crab & Seafood Supply',
                'category' => 'Dining Supplies',
                'vendor' => 'Kep Bay Fisheries',
                'amount' => 860.00,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'expense_date' => '2026-12-12',
                'title' => 'Pool Filtration & Salt Service',
                'category' => 'Maintenance',
                'vendor' => 'Coastal AquaTech',
                'amount' => 640.00,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'expense_date' => '2026-12-10',
                'title' => 'Electricity & Solar Grid',
                'category' => 'Utilities',
                'vendor' => 'EDC Kep',
                'amount' => 940.00,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}

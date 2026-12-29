<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UpdateServicesInventorySeeder extends Seeder
{
    public function run(): void
    {
        // Update ID 16 and ID 19 with new descriptions/title/price
        DB::table('services')->where('id', 16)->update([
            'description' => 'Refreshing zero-proof and low-ABV coastal spritzes served chilled in fresh young coconut shells with aromatic pandan leaf and pineapple foam.',
            'price' => 22.00,
        ]);

        DB::table('services')->where('id', 19)->update([
            'name' => 'Garden Barrel Wine Tasting',
            'description' => 'Curated outdoor tasting of aged red and crisp rosé wines served on rustic oak barrels overlooking our tranquil coastal garden.',
            'price' => 85.00,
        ]);

        // Set unit_type, stock_quantity, and capacity_per_unit for all 39 services
        $updates = [
            // Dining — Dishes & Sets
            1  => ['unit_type' => 'dish',   'stock_quantity' => 25, 'capacity_per_unit' => 1], // Artisan Coastal Breakfast
            2  => ['unit_type' => 'table',  'stock_quantity' => 6,  'capacity_per_unit' => 4], // Lantern Beachfront Crab Tasting
            3  => ['unit_type' => 'dish',   'stock_quantity' => 20, 'capacity_per_unit' => 2], // Sunset Pier Craft Cocktails
            8  => ['unit_type' => 'dish',   'stock_quantity' => 10, 'capacity_per_unit' => 3], // Kep Blue Crab Claypot Feast
            9  => ['unit_type' => 'dish',   'stock_quantity' => 12, 'capacity_per_unit' => 2], // Charcoal Gulf Catch Platter
            10 => ['unit_type' => 'table',  'stock_quantity' => 4,  'capacity_per_unit' => 2], // Khmer Heritage Degustation
            11 => ['unit_type' => 'table',  'stock_quantity' => 8,  'capacity_per_unit' => 4], // Sunlit Garden Brunch Table
            12 => ['unit_type' => 'table',  'stock_quantity' => 5,  'capacity_per_unit' => 2], // Wood-Fired Reef Lobster Table
            13 => ['unit_type' => 'table',  'stock_quantity' => 3,  'capacity_per_unit' => 2], // Beachfront Lantern Chef Counter

            // Drinks
            14 => ['unit_type' => 'dish',   'stock_quantity' => 18, 'capacity_per_unit' => 1], // Kampot Pepper Negroni Flight
            15 => ['unit_type' => 'table',  'stock_quantity' => 6,  'capacity_per_unit' => 2], // Tidewater Cellar Pairing
            16 => ['unit_type' => 'dish',   'stock_quantity' => 24, 'capacity_per_unit' => 1], // Coconut & Pandan Spritz Bar
            17 => ['unit_type' => 'dish',   'stock_quantity' => 20, 'capacity_per_unit' => 1], // Smoked Tamarind Sunset Sour
            18 => ['unit_type' => 'dish',   'stock_quantity' => 15, 'capacity_per_unit' => 1], // Artisanal Mezcal & Pomelo Bar
            19 => ['unit_type' => 'table',  'stock_quantity' => 4,  'capacity_per_unit' => 2], // Garden Barrel Wine Tasting

            // Spa
            4  => ['unit_type' => 'slot',   'stock_quantity' => 5,  'capacity_per_unit' => 2], // Tide & Stone Couples Spa Ritual
            5  => ['unit_type' => 'slot',   'stock_quantity' => 12, 'capacity_per_unit' => 1], // Sunrise Cliffside Yoga & Sound Bath
            21 => ['unit_type' => 'slot',   'stock_quantity' => 6,  'capacity_per_unit' => 1], // Kru Khmer Herbal Compress Ritual
            22 => ['unit_type' => 'slot',   'stock_quantity' => 4,  'capacity_per_unit' => 2], // Sunset Lagoon Hydrotherapy
            23 => ['unit_type' => 'slot',   'stock_quantity' => 8,  'capacity_per_unit' => 1], // Coconut & Sea Salt Body Glow
            24 => ['unit_type' => 'slot',   'stock_quantity' => 2,  'capacity_per_unit' => 2], // Royal Villa Couples Sanctuary
            25 => ['unit_type' => 'slot',   'stock_quantity' => 6,  'capacity_per_unit' => 1], // Bamboo & Neroli Facial Renewal

            // Yoga
            26 => ['unit_type' => 'slot',   'stock_quantity' => 15, 'capacity_per_unit' => 1], // Cliffside Sunrise Breath & Yoga
            27 => ['unit_type' => 'slot',   'stock_quantity' => 12, 'capacity_per_unit' => 1], // Dusk Tibetan Bowl Sound Bath
            28 => ['unit_type' => 'slot',   'stock_quantity' => 4,  'capacity_per_unit' => 2], // Private Morning Flow Session
            29 => ['unit_type' => 'slot',   'stock_quantity' => 8,  'capacity_per_unit' => 1], // Retreat Recovery Yin Immersion
            30 => ['unit_type' => 'slot',   'stock_quantity' => 6,  'capacity_per_unit' => 1], // Aerial Silk Coastal Stretch

            // Excursions
            6  => ['unit_type' => 'rental', 'stock_quantity' => 4,  'capacity_per_unit' => 4], // Private Airport Chauffeur SUV
            7  => ['unit_type' => 'rental', 'stock_quantity' => 2,  'capacity_per_unit' => 8], // Private Yacht Island Charter
            31 => ['unit_type' => 'slot',   'stock_quantity' => 10, 'capacity_per_unit' => 1], // Kep National Park Guided Hike
            32 => ['unit_type' => 'slot',   'stock_quantity' => 8,  'capacity_per_unit' => 2], // Kampot Pepper Farm Sunset Tour
            33 => ['unit_type' => 'slot',   'stock_quantity' => 10, 'capacity_per_unit' => 1], // Crab Market Morning Walk
            34 => ['unit_type' => 'rental', 'stock_quantity' => 3,  'capacity_per_unit' => 6], // Koh Tonsay Snorkel & Picnic
            35 => ['unit_type' => 'slot',   'stock_quantity' => 12, 'capacity_per_unit' => 1], // Salt Fields Golden Hour Walk

            // Transfers
            36 => ['unit_type' => 'rental', 'stock_quantity' => 2,  'capacity_per_unit' => 10], // Sunset Catamaran Champagne Sail
            37 => ['unit_type' => 'rental', 'stock_quantity' => 5,  'capacity_per_unit' => 4],  // Private Chauffeur Airport Transfer
            38 => ['unit_type' => 'rental', 'stock_quantity' => 3,  'capacity_per_unit' => 8],  // Koh Tonsay Speedboat Crossing
            39 => ['unit_type' => 'rental', 'stock_quantity' => 4,  'capacity_per_unit' => 4],  // Kampot River Town Chauffeur
            40 => ['unit_type' => 'rental', 'stock_quantity' => 2,  'capacity_per_unit' => 6],  // Private Bay Tender Charter
        ];

        foreach ($updates as $id => $data) {
            DB::table('services')->where('id', $id)->update($data);
        }
    }
}

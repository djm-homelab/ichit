<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $ranks = [
            ['OTH', 'Other'],
            ['MUSN', 'Musician'],
            ['LCPL', 'Lance-Corporal'],
            ['CPL', 'Corporal'],
            ['SGT', 'Sergeant'],
            ['WO2', 'Warrant Officer Class 2'],
            ['WO1', 'Warrant Officer Class 1'],
            ['LT', 'Lieutenant'],
            ['CAPT', 'Captain'],
            ['MAJ', 'Major'],
            ['LTCOL', 'Lieutenant Colonel'],
            ['COL', 'Colonel'],
            ['BRIG', 'Brigadier'],
        ];

        foreach ($ranks as $rankId => [$abbreviation, $fullName]) {
            DB::table('rank')->insertOrIgnore([
                'rank_id' => $rankId + 1,
                'rank_abbrev' => $abbreviation,
                'rank_full' => $fullName,
            ]);
        }

        $events = [
            100 => 'Create Member', 101 => 'Modify Member', 102 => 'Delete Member',
            200 => 'Create product', 201 => 'Modify product', 202 => 'Delete product',
            300 => 'Create category', 301 => 'Modify category', 302 => 'Delete category',
            400 => 'Change stock - Member purchase', 401 => 'Write off stock',
            402 => 'Add Stock - routine restocking', 403 => 'Adjust stock up after count',
            404 => 'Adjust stock down after count', 500 => 'Record member payment',
            501 => 'Record cash sale', 502 => 'Record sale from shout',
            600 => 'Add Fortnightly Subs', 601 => 'Add other amount to bill',
            602 => 'Money Over the Bar', 700 => 'Generate Bills',
            701 => 'Member Balance Snapshot', 800 => 'Unchit Product',
        ];

        foreach ($events as $eventId => $description) {
            DB::table('event_types')->insertOrIgnore([
                'event_type' => $eventId,
                'event_description' => $description,
            ]);
        }

        foreach ([
            'member_green' => 0,
            'member_notice' => 50,
            'member_warning' => 100,
            'shout' => 0,
            'stock_green' => 50,
            'stock_notice' => 13,
            'stock_warning' => 3,
            'subs_amount' => 5,
        ] as $title => $value) {
            DB::table('settings')->insertOrIgnore(['title' => $title, 'value' => $value]);
        }

        if (DB::table('unit_name')->doesntExist()) {
            DB::table('unit_name')->insert(['name' => 'Social Club']);
        }
    }
}

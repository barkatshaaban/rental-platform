<?php

namespace Database\Seeders;

use App\Models\Facility;
use Illuminate\Database\Seeder;

class FacilitySeeder extends Seeder
{
    public function run(): void
    {
        $facilities = [
            ['name' => 'WiFi / Internet', 'icon' => 'ti-wifi'],
            ['name' => 'Running water', 'icon' => 'ti-droplet'],
            ['name' => '24hr Electricity', 'icon' => 'ti-bolt'],
            ['name' => 'Security guard', 'icon' => 'ti-shield'],
            ['name' => 'Furnished room', 'icon' => 'ti-sofa'],
            ['name' => 'Private bathroom', 'icon' => 'ti-bath'],
            ['name' => 'Shared kitchen', 'icon' => 'ti-tools-kitchen'],
            ['name' => 'Parking space', 'icon' => 'ti-car'],
            ['name' => 'Study room', 'icon' => 'ti-book'],
            ['name' => 'Fenced compound', 'icon' => 'ti-fence'],
        ];

        foreach ($facilities as $facility) {
            Facility::firstOrCreate(['name' => $facility['name']], $facility);
        }
    }
}

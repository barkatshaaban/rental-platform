<?php

namespace Database\Seeders;

use App\Models\Institution;
use Illuminate\Database\Seeder;

class InstitutionSeeder extends Seeder
{
    public function run(): void
    {
        $institutions = [
            ['name' => 'University of Dar es Salaam (UDSM)', 'address' => 'Mlimani, Dar es Salaam', 'latitude' => -6.7735, 'longitude' => 39.2088],
            ['name' => 'Ardhi University (ARU)', 'address' => 'Observation Hill, Dar es Salaam', 'latitude' => -6.7773, 'longitude' => 39.2103],
            ['name' => 'Muhimbili University of Health and Allied Sciences (MUHAS)', 'address' => 'Upanga, Dar es Salaam', 'latitude' => -6.8078, 'longitude' => 39.2775],
            ['name' => 'Dar es Salaam Institute of Technology (DIT)', 'address' => 'Chang\'ombe, Dar es Salaam', 'latitude' => -6.8481, 'longitude' => 39.2731],
['name' => 'National Institute of Transport (NIT)', 'address' => 'mabibo, Dar es Salaam', 'latitude' => -6.8091, 'longitude' => 39.2219],        ];

        foreach ($institutions as $institution) {
            Institution::firstOrCreate(['name' => $institution['name']], $institution);
        }
    }
}

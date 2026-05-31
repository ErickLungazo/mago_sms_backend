<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Certification;
use App\Models\CertificationLevel;

class CertificationSeeder extends Seeder
{
    public function run(): void
    {
        $cdacc = Certification::create([
            'name' => 'TVET CDACC',
            'acronym' => 'CDACC',
            'description' => 'Technical and Vocational Education and Training Curriculum Development, Assessment and Certification Council'
        ]);

        $levels = [
            ['name' => 'Level 3', 'duration_months' => 6],
            ['name' => 'Level 4', 'duration_months' => 12],
            ['name' => 'Level 5', 'duration_months' => 24],
            ['name' => 'Level 6', 'duration_months' => 36],
        ];

        foreach ($levels as $level) {
            $cdacc->levels()->create($level);
        }

        $nita = Certification::create([
            'name' => 'NITA',
            'acronym' => 'NITA',
            'description' => 'National Industrial Training Authority'
        ]);

        $nitaLevels = [
            ['name' => 'Grade Trade Test 3', 'duration_months' => 12],
            ['name' => 'Grade Trade Test 2', 'duration_months' => 12],
            ['name' => 'Grade Trade Test 1', 'duration_months' => 12],
            ['name' => 'Master Craft', 'duration_months' => 24],
        ];

        foreach ($nitaLevels as $level) {
            $nita->levels()->create($level);
        }

        $knec = Certification::create([
            'name' => 'KNEC',
            'acronym' => 'KNEC',
            'description' => 'Kenya National Examinations Council'
        ]);

        $knecLevels = [
            ['name' => 'Artisan', 'duration_months' => 12],
            ['name' => 'Certificate', 'duration_months' => 24],
            ['name' => 'Diploma', 'duration_months' => 36],
        ];

        foreach ($knecLevels as $level) {
            $knec->levels()->create($level);
        }
    }
}

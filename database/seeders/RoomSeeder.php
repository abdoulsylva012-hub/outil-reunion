<?php

namespace Database\Seeders;

use App\Models\Salle;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RoomSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        Salle::create([
            'nom' => 'Salle A',
            'localisation' => 'Bâtiment 1',
            'capacite' => 10,
            'notes' => 'Petite salle de réunion - Équipée d\'un vidéoprojecteur',
        ]);

        Salle::create([
            'nom' => 'Salle B',
            'localisation' => 'Bâtiment 2',
            'capacite' => 20,
            'notes' => 'Salle de conférence moyenne - Tableau blanc et écran',
        ]);

        Salle::create([
            'nom' => 'Salle Conf',
            'localisation' => 'Amphi',
            'capacite' => 50,
            'notes' => 'Grande salle de conférence - Système audiovisuel complet',
        ]);
    }
}

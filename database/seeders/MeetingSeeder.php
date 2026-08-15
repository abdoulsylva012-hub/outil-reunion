<?php

namespace Database\Seeders;

use App\Models\Horaire;
use App\Models\Meeting;
use App\Models\Reservation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class MeetingSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // Récupérer les utilisateurs
        $admin = User::where('role', User::ROLE_ADMIN)->first();
        $organisateurs = User::where('role', User::ROLE_ORGANISATEUR)->get();
        $participants = User::where('role', User::ROLE_PARTICIPANT)->get();

        $voteOptions = ['ok', 'si_besoin', 'indispo'];

        // Réunion 1
        $meeting1 = Meeting::create([
            'titre' => 'Réunion Planification Q3',
            'agenda' => 'Discussion sur les objectifs du Q3, roadmap produit et allocation des ressources.',
            'organizer_id' => $organisateurs[0]->id,
            'duration_minutes' => 60,
            'status' => Meeting::STATUS_VOTING,
            'deadline_vote' => Carbon::now()->addDays(3),
            'salle_id' => null,
            'final_slot_id' => null,
        ]);

        // Ajouter les participants à la réunion 1
        $meeting1->members()->attach([
            $organisateurs[0]->id,
            $participants[0]->id,
            $participants[1]->id,
            $participants[2]->id,
        ]);

        // Créer les créneaux pour la réunion 1
        $slots1 = [
            ['debut_a' => Carbon::now()->addDays(5)->setHour(9)->setMinute(0), 'termine_a' => Carbon::now()->addDays(5)->setHour(10)->setMinute(0)],
            ['debut_a' => Carbon::now()->addDays(5)->setHour(14)->setMinute(0), 'termine_a' => Carbon::now()->addDays(5)->setHour(15)->setMinute(0)],
            ['debut_a' => Carbon::now()->addDays(6)->setHour(10)->setMinute(0), 'termine_a' => Carbon::now()->addDays(6)->setHour(11)->setMinute(0)],
        ];

        foreach ($slots1 as $slotData) {
            $horaire = Horaire::create([
                'reunion_id' => $meeting1->id,
                'debut_a' => $slotData['debut_a'],
                'termine_a' => $slotData['termine_a'],
            ]);

            // Créer les votes aléatoires pour ce créneau
            $meeting1Members = $meeting1->members;
            foreach ($meeting1Members as $member) {
                Reservation::create([
                    'reunion_id' => $meeting1->id,
                    'horaire_id' => $horaire->id,
                    'user_id' => $member->id,
                    'vote' => $voteOptions[array_rand($voteOptions)],
                ]);
            }
        }

        // Réunion 2
        $meeting2 = Meeting::create([
            'titre' => 'Réunion Bilan Mensuel',
            'agenda' => 'Revue des résultats du mois, analyse des métriques clés et planification du mois suivant.',
            'organizer_id' => $organisateurs[1]->id,
            'duration_minutes' => 45,
            'status' => Meeting::STATUS_VOTING,
            'deadline_vote' => Carbon::now()->addDays(2),
            'salle_id' => null,
            'final_slot_id' => null,
        ]);

        // Ajouter les participants à la réunion 2
        $meeting2->members()->attach([
            $organisateurs[1]->id,
            $admin->id,
            $participants[0]->id,
            $participants[1]->id,
            $participants[2]->id,
        ]);

        // Créer les créneaux pour la réunion 2
        $slots2 = [
            ['debut_a' => Carbon::now()->addDays(7)->setHour(8)->setMinute(30), 'termine_a' => Carbon::now()->addDays(7)->setHour(9)->setMinute(15)],
            ['debut_a' => Carbon::now()->addDays(7)->setHour(15)->setMinute(0), 'termine_a' => Carbon::now()->addDays(7)->setHour(15)->setMinute(45)],
            ['debut_a' => Carbon::now()->addDays(8)->setHour(11)->setMinute(0), 'termine_a' => Carbon::now()->addDays(8)->setHour(11)->setMinute(45)],
        ];

        foreach ($slots2 as $slotData) {
            $horaire = Horaire::create([
                'reunion_id' => $meeting2->id,
                'debut_a' => $slotData['debut_a'],
                'termine_a' => $slotData['termine_a'],
            ]);

            // Créer les votes aléatoires pour ce créneau
            $meeting2Members = $meeting2->members;
            foreach ($meeting2Members as $member) {
                Reservation::create([
                    'reunion_id' => $meeting2->id,
                    'horaire_id' => $horaire->id,
                    'user_id' => $member->id,
                    'vote' => $voteOptions[array_rand($voteOptions)],
                ]);
            }
        }
    }
}

<?php

namespace App\Services;

use App\Models\Horaire;
use App\Models\Meeting;
use Illuminate\Support\Facades\DB;

class SlotScoringService
{
    /**
     * Calcule le score d'un créneau selon la formule :
     * score = 3 * #OK + 1 * #IF_NEEDED - 1 * #NO
     *
     * Les participants 'required' (via membre_reunion.role) comptent
     * double dans les décomptes #OK et #IF_NEEDED.
     * Les votes 'indispo' ne sont jamais doublés.
     */
    public function score(Horaire $slot): int
    {
        $votes = DB::table('reservation')
            ->join('membre_reunion', function ($join) use ($slot) {
                $join->on('membre_reunion.reunion_id', '=', 'reservation.reunion_id')
                     ->on('membre_reunion.user_id', '=', 'reservation.user_id');
            })
            ->where('reservation.horaire_id', $slot->id)
            ->where('reservation.reunion_id', $slot->reunion_id)
            ->select('reservation.vote', 'membre_reunion.role')
            ->get();

        $ok = 0;
        $ifNeeded = 0;
        $no = 0;

        foreach ($votes as $vote) {
            $multiplier = ($vote->role === 'required') ? 2 : 1;

            match ($vote->vote) {
                'ok'        => $ok += $multiplier,
                'si_besoin' => $ifNeeded += $multiplier,
                'indispo'   => $no += 1, // NO n'est jamais doublé
                default     => null,
            };
        }

        return 3 * $ok + 1 * $ifNeeded - 1 * $no;
    }

    /**
     * Retourne le nombre de participants 'required' ayant voté OK
     * pour ce créneau. Utilisé comme premier critère de départage.
     */
    public function countRequiredOk(Horaire $slot): int
    {
        return DB::table('reservation')
            ->join('membre_reunion', function ($join) use ($slot) {
                $join->on('membre_reunion.reunion_id', '=', 'reservation.reunion_id')
                     ->on('membre_reunion.user_id', '=', 'reservation.user_id');
            })
            ->where('reservation.horaire_id', $slot->id)
            ->where('reservation.reunion_id', $slot->reunion_id)
            ->where('membre_reunion.role', 'required')
            ->where('reservation.vote', 'ok')
            ->count();
    }

    /**
     * Vérifie si le créneau est en conflit avec une salle déjà réservée
     * par une autre réunion confirmée (status = CONFIRMER).
     *
     * Un conflit existe si un autre créneau d'une réunion confirmée
     * utilisant la même salle a des horaires qui se chevauchent.
     */
    public function hasRoomConflict(Horaire $slot): bool
    {
        $meeting = $slot->meeting;

        if (! $meeting->salle_id) {
            return false; // Pas de salle assignée → pas de conflit possible
        }

        return DB::table('horaire as h')
            ->join('reunion as r', 'r.id', '=', 'h.reunion_id')
            ->where('r.salle_id', $meeting->salle_id)
            ->where('r.status', Meeting::STATUS_CONFIRMED)
            ->where('h.id', '!=', $slot->id)
            ->where('h.debut_a', '<', $slot->termine_a)
            ->where('h.termine_a', '>', $slot->debut_a)
            ->exists();
    }

    /**
     * Recommande le meilleur créneau pour une réunion :
     *
     * 1. Filtre les créneaux sans conflit de salle
     * 2. Trie par score décroissant (score le plus élevé)
     * 3. Départage par nombre de 'required' ayant voté OK (décroissant)
     * 4. Départage final par date la plus proche de maintenant (croissant)
     *
     * @return Horaire|null Le meilleur créneau, ou null si aucun n'est disponible
     */
    public function recommend(Meeting $meeting): ?Horaire
    {
        $slots = $meeting->horaires;

        $scored = [];

        foreach ($slots as $slot) {
            if ($this->hasRoomConflict($slot)) {
                continue;
            }

            $score = $this->score($slot);
            $requiredOk = $this->countRequiredOk($slot);
            $dateDiff = abs(now()->diffInSeconds($slot->debut_a));

            $scored[] = [
                'slot'       => $slot,
                'score'      => $score,
                'requiredOk' => $requiredOk,
                'dateDiff'   => $dateDiff,
            ];
        }

        if (empty($scored)) {
            return null;
        }

        usort($scored, function (array $a, array $b) {
            // 1. Score le plus élevé
            if ($a['score'] !== $b['score']) {
                return $b['score'] <=> $a['score'];
            }
            // 2. Plus de 'required' OK
            if ($a['requiredOk'] !== $b['requiredOk']) {
                return $b['requiredOk'] <=> $a['requiredOk'];
            }
            // 3. Date la plus proche
            return $a['dateDiff'] <=> $b['dateDiff'];
        });

        return $scored[0]['slot'];
    }
}


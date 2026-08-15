<?php

namespace App\Services;

use App\Models\Meeting;
use App\Models\Salle;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ConflictDetectionService
{
    /**
     * Vérifie si une salle est disponible pour un intervalle donné.
     *
     * Parcourt les réservations de salles (via horaire + reunion)
     * pour détecter tout chevauchement avec une réunion CONFIRMER
     * utilisant la même salle.
     *
     * @param  Salle       $room    La salle à vérifier
     * @param  Carbon      $start   Début de l'intervalle
     * @param  Carbon      $end     Fin de l'intervalle
     * @param  Meeting|null $exclude Réunion à exclure de la vérification (lors d'une modification)
     * @return bool                 True si la salle est disponible
     */
    public function isRoomAvailable(Salle $room, Carbon $start, Carbon $end, ?Meeting $exclude = null): bool
    {
        $query = DB::table('horaire as h')
            ->join('reunion as r', 'r.id', '=', 'h.reunion_id')
            ->where('r.salle_id', $room->id)
            ->where('r.status', Meeting::STATUS_CONFIRMED)
            ->whereRaw('h.debut_a < ?', [$end])
            ->whereRaw('h.termine_a > ?', [$start]);

        // Exclure une réunion spécifique (utile lors de la modification d'une réunion)
        if ($exclude !== null) {
            $query->where('h.reunion_id', '!=', $exclude->id);
        }

        return ! $query->exists();
    }

    /**
     * Vérifie si un participant a déjà une réunion CONFIRMÉE
     * sur le créneau donné.
     *
     * Parcourt les membres de réunions (membre_reunion) liés à des
     * horaires (horaire) de réunions confirmées (reunion.status = CONFIRMER)
     * pour détecter un chevauchement avec l'intervalle fourni.
     *
     * @param  User   $user  Le participant à vérifier
     * @param  Carbon $start Début de l'intervalle
     * @param  Carbon $end   Fin de l'intervalle
     * @return bool          True si un conflit existe
     */
    public function hasParticipantConflict(User $user, Carbon $start, Carbon $end): bool
    {
        return DB::table('membre_reunion as mr')
            ->join('reunion as r', 'r.id', '=', 'mr.reunion_id')
            ->join('horaire as h', 'h.reunion_id', '=', 'r.id')
            ->where('mr.user_id', $user->id)
            ->where('r.status', Meeting::STATUS_CONFIRMED)
            ->whereRaw('h.debut_a < ?', [$end])
            ->whereRaw('h.termine_a > ?', [$start])
            ->exists();
    }
}


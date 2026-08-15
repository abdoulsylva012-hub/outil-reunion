<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Horaire;
use App\Models\Meeting;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class VoteController extends Controller
{
    /**
     * Affiche la page de vote pour une réunion.
     */
    public function index(Meeting $meeting)
    {
        $user = auth()->user();

        // Vérifier que l'utilisateur est membre de la réunion
        $isMember = $meeting->members()->where('user_id', $user->id)->exists();
        abort_unless($isMember, 403, 'Vous n\'êtes pas membre de cette réunion.');

        // Récupérer tous les créneaux
        $horaires = $meeting->horaires()->orderBy('id')->get(['id', 'debut_a', 'termine_a']);

        // Récupérer les votes existants de l'utilisateur (par horaire_id)
        $userVotes = Reservation::where('reunion_id', $meeting->id)
            ->where('user_id', $user->id)
            ->get()
            ->keyBy('horaire_id')
            ->map(fn ($r) => $r->vote);

        // Pour chaque créneau : calculer les scores (ok, si_besoin, indispo)
        $scores = [];
        foreach ($horaires as $horaire) {
            $votes = Reservation::where('reunion_id', $meeting->id)
                ->where('horaire_id', $horaire->id)
                ->selectRaw("vote, COUNT(*) as count")
                ->groupBy('vote')
                ->pluck('count', 'vote');

            $scores[$horaire->id] = [
                'ok' => (int) ($votes['ok'] ?? 0),
                'si_besoin' => (int) ($votes['si_besoin'] ?? 0),
                'indispo' => (int) ($votes['indispo'] ?? 0),
                'total' => (int) ($votes->sum()),
            ];
        }

        return Inertia::render('Reunions/Vote', [
            'meeting' => $meeting,
            'horaires' => $horaires,
            'userVotes' => $userVotes,
            'scores' => $scores,
        ]);
    }

    /**
     * Enregistre ou met à jour le vote d'un utilisateur pour un créneau.
     */
    public function store(Request $request, Meeting $meeting)
    {
        $user = auth()->user();

        // Vérifier que la réunion est en vote
        abort_unless($meeting->status === Meeting::STATUS_VOTING, 403, 'Le vote est fermé.');

        $validated = $request->validate([
            'horaire_id' => 'required|exists:horaire,id',
            'vote' => 'required|in:ok,si_besoin,indispo',
        ]);

        // Vérifier que le créneau appartient bien à cette réunion
        $horaire = Horaire::where('id', $validated['horaire_id'])
            ->where('reunion_id', $meeting->id)
            ->firstOrFail();

        // Upsert : créer ou mettre à jour le vote (unique par horaire_id + user_id)
        Reservation::updateOrCreate(
            [
                'reunion_id' => $meeting->id,
                'horaire_id' => $horaire->id,
                'user_id' => $user->id,
            ],
            [
                'vote' => $validated['vote'],
            ]
        );

        // Re-calculer les scores pour retourner l'état frais
        $votes = Reservation::where('reunion_id', $meeting->id)
            ->where('horaire_id', $horaire->id)
            ->selectRaw("vote, COUNT(*) as count")
            ->groupBy('vote')
            ->pluck('count', 'vote');

        return response()->json([
            'success' => true,
            'newScore' => [
                'ok' => (int) ($votes['ok'] ?? 0),
                'si_besoin' => (int) ($votes['si_besoin'] ?? 0),
                'indispo' => (int) ($votes['indispo'] ?? 0),
                'total' => (int) ($votes->sum()),
            ],
        ]);
    }

    /**
     * Permet à un participant de modifier son vote tant que la réunion
     * n'est pas CONFIRMED. Utilise updateOrCreate.
     * Retourne le nouveau score du créneau en JSON pour mise à jour temps réel.
     */
    public function update(Request $request, Meeting $meeting)
    {
        $user = auth()->user();

        // Interdire la modification si la réunion est confirmée ou annulée
        abort_if(
            in_array($meeting->status, [Meeting::STATUS_CONFIRMED, 'ANNULER'], true),
            403,
            'Le vote est clôturé, vous ne pouvez plus modifier votre avis.'
        );

        $validated = $request->validate([
            'horaire_id' => 'required|exists:horaire,id',
            'vote' => 'required|in:ok,si_besoin,indispo',
        ]);

        // Vérifier que le créneau appartient bien à cette réunion
        $horaire = Horaire::where('id', $validated['horaire_id'])
            ->where('reunion_id', $meeting->id)
            ->firstOrFail();

        // Vérifier que l'utilisateur avait déjà voté pour ce créneau (c'est une modification)
        $existing = Reservation::where('reunion_id', $meeting->id)
            ->where('horaire_id', $horaire->id)
            ->where('user_id', $user->id)
            ->first();

        abort_unless($existing, 404, 'Aucun vote existant à modifier pour ce créneau.');

        // Mettre à jour le vote
        $existing->update(['vote' => $validated['vote']]);

        // Re-calculer les scores pour retourner l'état frais
        $votes = Reservation::where('reunion_id', $meeting->id)
            ->where('horaire_id', $horaire->id)
            ->selectRaw("vote, COUNT(*) as count")
            ->groupBy('vote')
            ->pluck('count', 'vote');

        return response()->json([
            'success' => true,
            'message' => 'Vote modifié avec succès.',
            'newScore' => [
                'ok' => (int) ($votes['ok'] ?? 0),
                'si_besoin' => (int) ($votes['si_besoin'] ?? 0),
                'indispo' => (int) ($votes['indispo'] ?? 0),
                'total' => (int) ($votes->sum()),
            ],
        ]);
    }
}


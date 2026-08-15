<?php

namespace App\Http\Controllers;

use App\Models\Meeting;
use App\Models\Reservation;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    private function finalSlotForMeeting(Meeting $meeting): ?string
    {
        // Le projet n’expose pas encore clairement "horaire_final" côté modèle.
        // Stratégie: prendre le dernier créneau (termine_a max).
        $final = $meeting->horaires()
            ->orderByRaw('COALESCE(termine_a, debut_a) DESC')
            ->first(['debut_a', 'termine_a']);

        if (!$final) {
            return null;
        }

        if ($final->debut_a && $final->termine_a) {
            return trim(((string) $final->debut_a) . ' - ' . ((string) $final->termine_a));
        }

        return ($final->termine_a ?? $final->debut_a) ? (string) ($final->termine_a ?? $final->debut_a) : null;
    }

    private function statusBadge(string $status): array
    {
        return match ($status) {
            Meeting::STATUS_VOTING => ['label' => 'EN_VOTE', 'class' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200'],
            Meeting::STATUS_DRAFT => ['label' => 'BROUILLON', 'class' => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-200'],
            default => ['label' => (string) $status, 'class' => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900 dark:text-indigo-200'],
        };
    }

    public function index(Request $request)
    {
        $user = $request->user();

        $mesReunions = Meeting::query()
            ->where('organizer_id', $user->id)
            ->with('horaires:id,reunion_id,debut_a,termine_a')
            ->orderByDesc('id')
            ->get()
            ->map(function (Meeting $m) {
                $finalSlot = $this->finalSlotForMeeting($m);

                return [
                    'id' => $m->id,
                    'titre' => $m->titre,
                    'status' => $m->status,
                    'statusBadge' => $this->statusBadge((string) $m->status),
                    'deadlineVote' => $m->deadline_vote ? Carbon::parse($m->deadline_vote)->toISOString() : null,
                                        'finalSlot' => $finalSlot,
                    'showVote' => (string) $m->status === Meeting::STATUS_VOTING,
                    'isDraft' => (string) $m->status === Meeting::STATUS_DRAFT,
                ];

            });

        // Invitations (participant) : on utilise la relation many-to-many
        // et on déduit "statut de son vote" via la table pivot / réservation.
        // Dans l’état actuel du projet: pas de colonnes de vote dans `membre_reunion`.
        // Donc on considère que le vote est "fait" s’il existe une réservation utilisateur.
        $invitations = Meeting::query()
            ->whereHas('members', function ($q) use ($user) {
                $q->where('users.id', $user->id);
            })
            ->with('horaires:id,reunion_id,debut_a,termine_a')
            ->orderByDesc('id')
            ->get()
            ->map(function (Meeting $m) use ($user) {
                $finalSlot = $this->finalSlotForMeeting($m);

                $reservation = Reservation::query()
                    ->where('reunion_id', $m->id)
                    ->where('user_id', $user->id)
                    ->first();

                $hasVoted = (bool) $reservation;

                return [
                    'id' => $m->id,
                    'titre' => $m->titre,
                    'status' => $m->status,
                    'statusBadge' => $this->statusBadge((string) $m->status),
                    'deadlineVote' => $m->deadline_vote ? Carbon::parse($m->deadline_vote)->toISOString() : null,
                    'finalSlot' => $finalSlot,
                    'showVote' => (string) $m->status === Meeting::STATUS_VOTING && !$hasVoted,
                    'hasVoted' => $hasVoted,
                ];
            });

        // Badge compte à rebours global: on prend la plus proche deadline parmi les réunions en vote
        $deadlineVotes = $invitations
            ->merge($mesReunions)
            ->pluck('deadlineVote')
            ->filter()
            ->map(fn ($d) => Carbon::parse($d));

        $nextDeadline = $deadlineVotes
            ->sort()
            ->first();

        return Inertia::render('Dashboard', [
            'mesReunions' => $mesReunions->values(),
            'invitations' => $invitations->values(),
            'nextVoteDeadline' => $nextDeadline ? $nextDeadline->toISOString() : null,
            'canCreateMeeting' => in_array($user->role, ['admin', 'organisateur'], true),
        ]);
    }
}


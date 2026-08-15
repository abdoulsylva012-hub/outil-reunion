<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateMeetingRequest;
use App\Models\Horaire;
use App\Models\Meeting;
use App\Models\Reservation;
use App\Models\RoomBooking;
use App\Models\Salle;
use App\Models\User;
use App\Notifications\MeetingCreatedNotification;
use App\Notifications\MeetingPublishedNotification;
use App\Services\ConflictDetectionService;
use App\Services\SlotScoringService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class MeetingController extends Controller
{
    private function ensureOrganizerOrAdmin(Meeting $meeting): void
    {
        $user = auth()->user();
        abort_unless($user, 403);

        $isAdmin = $user->role === User::ROLE_ADMIN;
        $isOrganizer = (int) $meeting->organizer_id === (int) $user->id;

        abort_unless($isAdmin || $isOrganizer, 403);
    }

    public function create()
    {
        $this->authorize('create', Meeting::class);

        // Récupérer tous les utilisateurs (sauf l'utilisateur courant) pour la sélection
        $users = User::where('id', '!=', auth()->id())
            ->orderBy('name')
            ->select('id', 'name', 'email', 'role')
            ->get();

        // Récupérer toutes les salles disponibles
        $salles = Salle::orderBy('nom')
            ->select('id', 'nom', 'localisation', 'capacite')
            ->get();

        return Inertia::render('Reunions/Create', [
            'canCreateMeeting' => true,
            'users' => $users,
            'salles' => $salles,
        ]);
    }

    public function store(CreateMeetingRequest $request)
    {
        $user = $request->user();

        $validated = $request->validated();

        $meeting = DB::transaction(function () use ($validated, $user): Meeting {
            $meeting = Meeting::create([
                'titre' => $validated['titre'],
                'agenda' => $validated['agenda'] ?? null,
                'organizer_id' => $user->id,
                'duration_minutes' => $validated['duration_minutes'],
                'salle_id' => $validated['salle_id'] ?? null,
                'status' => Meeting::STATUS_DRAFT,
            ]);

            $memberIds = collect($validated['members'])
                ->map(fn ($memberId) => (int) $memberId)
                ->reject(fn (int $memberId) => $memberId === $user->id)
                ->unique();

            $meeting->members()->attach($memberIds->mapWithKeys(fn (int $memberId) => [
                $memberId => ['role' => 'required', 'invite_status' => 'EN_ATTENTE'],
            ])->all());

            return $meeting;
        });

        $meeting->load(['organizer:id,name,email', 'salle:id,nom,localisation']);
        $meeting->members()->get()->each(
            fn (User $member) => $member->notify(new MeetingCreatedNotification($meeting)),
        );

        return redirect()->route('dashboard')->with('success', "La réunion \"{$meeting->titre}\" a été créée.");
    }

    public function publish(Meeting $meeting)
    {
        $this->ensureOrganizerOrAdmin($meeting);

        // DRAFT -> EN_VOTE
        $meeting->status = Meeting::STATUS_VOTING;
        // on peut fixer une deadline si besoin, sinon garder nullable
        $meeting->save();

        $horaireList = $meeting->horaires()
            ->orderBy('id')
            ->get(['debut_a', 'termine_a'])
            ->map(function (Horaire $h) {
                $debut = $h->debut_a ? (string) $h->debut_a : '';
                $fin = $h->termine_a ? (string) $h->termine_a : '';

                return trim("{$debut}-{$fin}");
            })
            ->filter(fn ($v) => $v !== '');

        // lien de vote
        $voteUrl = route('reunions.vote', $meeting);

        $meeting->members()
            ->get()
            ->each(function (User $user) use ($meeting, $horaireList, $voteUrl) {
                $user->notify(new MeetingPublishedNotification($meeting, $horaireList->values()->all(), $voteUrl));
            });

        return redirect()->back()->with('success', 'Réunion publiée (EN_VOTE) et mails envoyés.');
    }

    // page de vote (simple skeleton)
    public function vote(Meeting $meeting)
    {
        // TODO: UI vote
        $horaireList = $meeting->horaires()->orderBy('id')->get(['id', 'debut_a', 'termine_a']);

        return Inertia::render('Reunions/Vote', [
            'meeting' => $meeting,
            'horaireList' => $horaireList,
        ]);
    }

    /**
     * Affiche la page de confirmation (choix du créneau et de la salle).
     */
    public function confirmPage(Meeting $meeting)
    {
        $this->ensureOrganizerOrAdmin($meeting);

        $horaires = $meeting->horaires()->orderBy('id')->get();
        $membersCount = $meeting->members()->count();

        // Calculer les scores pour chaque créneau
        $scoringService = app(SlotScoringService::class);
        $recommendedSlot = $scoringService->recommend($meeting);

        $slotData = [];
        foreach ($horaires as $h) {
            $score = $scoringService->score($h);
            $requiredOk = $scoringService->countRequiredOk($h);

            // Compter les votes par type
            $votes = Reservation::where('reunion_id', $meeting->id)
                ->where('horaire_id', $h->id)
                ->selectRaw('vote, COUNT(*) as count')
                ->groupBy('vote')
                ->pluck('count', 'vote');

            $slotData[] = [
                'id' => $h->id,
                'debut_a' => (string) $h->debut_a,
                'termine_a' => (string) $h->termine_a,
                'score' => $score,
                'required_ok' => $requiredOk,
                'is_recommended' => $recommendedSlot && $recommendedSlot->id === $h->id,
                'votes' => [
                    'ok' => (int) ($votes['ok'] ?? 0),
                    'si_besoin' => (int) ($votes['si_besoin'] ?? 0),
                    'indispo' => (int) ($votes['indispo'] ?? 0),
                    'total' => (int) ($votes->sum()),
                ],
            ];
        }

        // Récupérer toutes les salles avec leur capacité
        $salles = Salle::all(['id', 'nom', 'localisation', 'capacite']);

        return Inertia::render('Reunions/Confirm', [
            'meeting' => $meeting,
            'slotData' => $slotData,
            'salles' => $salles,
            'membersCount' => $membersCount,
            'recommendedSlotId' => $recommendedSlot ? $recommendedSlot->id : null,
        ]);
    }

    /**
     * Confirme une réunion : vérifie la salle, la capacité, enregistre tout et verrouille.
     */
    public function confirm(Request $request, Meeting $meeting)
    {
        $this->ensureOrganizerOrAdmin($meeting);

        // Vérifier que la réunion est en vote
        abort_unless($meeting->status === Meeting::STATUS_VOTING, 422, 'La réunion n\'est pas en phase de vote.');

        $validated = $request->validate([
            'horaire_id' => 'required|exists:horaire,id',
            'salle_id' => 'required|exists:salle,id',
        ]);

        // Vérifier que le créneau appartient à cette réunion
        $horaire = Horaire::where('id', $validated['horaire_id'])
            ->where('reunion_id', $meeting->id)
            ->firstOrFail();

        // Récupérer la salle
        $salle = Salle::findOrFail($validated['salle_id']);

        // (2) Vérifier que la capacité de la salle >= nombre de participants
        $membersCount = $meeting->members()->count();
        if ($salle->capacite < $membersCount) {
            return response()->json([
                'message' => "La salle « {$salle->nom} » a une capacité de {$salle->capacite} personnes, mais la réunion nécessite {$membersCount} participants.",
                'errors' => ['salle_id' => ['Capacité insuffisante.']],
            ], 422);
        }

        // (1) Vérifier la disponibilité de la salle via ConflictDetectionService
        $conflictService = app(ConflictDetectionService::class);
        $start = Carbon::parse($horaire->debut_a);
        $end = Carbon::parse($horaire->termine_a);

        if (! $conflictService->isRoomAvailable($salle, $start, $end, $meeting)) {
            return response()->json([
                'message' => "La salle « {$salle->nom} » n'est pas disponible sur le créneau {$horaire->debut_a} — {$horaire->termine_a}. Un conflit avec une autre réunion confirmée a été détecté.",
                'errors' => ['salle_id' => ['Conflit de disponibilité détecté.']],
            ], 422);
        }

        // Vérifier aussi les conflits participants (optionnel, recommandé)
        $participantsWithConflict = [];
        foreach ($meeting->members()->get() as $member) {
            if ($conflictService->hasParticipantConflict($member, $start, $end)) {
                $participantsWithConflict[] = $member->name;
            }
        }

        // (3) Passer le statut en CONFIRMER
        $meeting->status = Meeting::STATUS_CONFIRMED;
        // (4) Enregistrer final_slot_id
        $meeting->final_slot_id = $horaire->id;
        // (5) Lier la salle à la réunion
        $meeting->salle_id = $salle->id;
        $meeting->save();

        // (5) Créer une entrée dans room_bookings
        RoomBooking::create([
            'reunion_id' => $meeting->id,
            'salle_id' => $salle->id,
            'horaire_id' => $horaire->id,
        ]);

        // (6) Verrouiller les votes — le statut CONFIRMER suffit,
        // le VoteController refuse déjà les votes si status !== EN_VOTE

        $message = 'Réunion confirmée avec succès.';
        if (! empty($participantsWithConflict)) {
            $message .= ' Attention : certains participants ('.implode(', ', $participantsWithConflict).') ont un conflit d\'horaire avec une autre réunion confirmée.';
        }

        return redirect()->route('dashboard')
            ->with('success', $message);
    }

    /**
     * Récupère la liste des utilisateurs pour la sélection lors de la création.
     */
    public function getUsers(Request $request)
    {
        $this->authorize('create', Meeting::class);

        $query = User::where('id', '!=', auth()->id())
            ->orderBy('name');

        // Filtrer par terme de recherche si fourni
        if ($request->has('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->select('id', 'name', 'email', 'role')
            ->take(50)
            ->get();

        return response()->json($users);
    }
}

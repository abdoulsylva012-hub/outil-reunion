<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Meeting;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AttachmentController extends Controller
{
    /**
     * Configuration des uploads
     */
    private const MAX_FILE_SIZE = 10 * 1024 * 1024; // 10 MB

    private const ALLOWED_EXTENSIONS = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];

    private const ALLOWED_MIME_TYPES = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'image/jpeg',
        'image/png',
    ];

    /**
     * Vérifie les permissions de l'utilisateur sur la réunion
     */
    private function authorizeAttachmentAccess(Meeting $meeting): void
    {
        $user = auth()->user();
        abort_unless($user, 403);

        $isAdmin = $user->role === User::ROLE_ADMIN;
        $isOrganizer = (int) $meeting->organizer_id === (int) $user->id;
        $isMember = $meeting->members()->where('user_id', $user->id)->exists();

        abort_unless($isAdmin || $isOrganizer || $isMember, 403);
    }

    /**
     * Upload un fichier attaché à une réunion
     */
    public function store(Request $request, Meeting $meeting): JsonResponse
    {
        $this->authorizeAttachmentAccess($meeting);

        $request->validate([
            'file' => [
                'required',
                'file',
                'max:'.(self::MAX_FILE_SIZE / 1024), // convertir en KB pour Laravel
                'mimes:'.implode(',', self::ALLOWED_EXTENSIONS),
            ],
        ]);

        $file = $request->file('file');

        // Vérifier le type MIME
        $mimeType = $file->getMimeType();
        if (! in_array($mimeType, self::ALLOWED_MIME_TYPES, true)) {
            return response()->json([
                'error' => 'Type de fichier non autorisé.',
                'allowed' => self::ALLOWED_EXTENSIONS,
            ], 422);
        }

        // Créer le chemin de stockage
        $directory = "attachments/reunion-{$meeting->id}";
        $filename = time().'_'.$file->getClientOriginalName();
        $path = $directory.'/'.$filename;

        // Stocker le fichier
        if (! Storage::disk('public')->putFileAs($directory, $file, $filename)) {
            return response()->json([
                'error' => 'Erreur lors du téléchargement du fichier.',
            ], 500);
        }

        // Enregistrer dans la base de données
        $attachment = Attachment::create([
            'reunion_id' => $meeting->id,
            'filename' => $file->getClientOriginalName(),
            'path' => $path,
            'mime_type' => $mimeType,
            'size' => $file->getSize(),
        ]);

        return response()->json([
            'success' => true,
            'attachment' => [
                'id' => $attachment->id,
                'filename' => $attachment->filename,
                'path' => $attachment->path,
                'url' => $attachment->url,
                'size' => $attachment->formatted_size,
                'icon' => $attachment->icon,
                'extension' => $attachment->extension,
                'mime_type' => $attachment->mime_type,
                'created_at' => $attachment->created_at->toIso8601String(),
            ],
        ], 201);
    }

    /**
     * Supprime un attachement
     */
    public function destroy(Attachment $attachment): JsonResponse
    {
        // Vérifier les permissions
        $user = auth()->user();
        abort_unless($user, 403);

        $meeting = $attachment->meeting;
        $isAdmin = $user->role === User::ROLE_ADMIN;
        $isOrganizer = (int) $meeting->organizer_id === (int) $user->id;

        abort_unless($isAdmin || $isOrganizer, 403);

        try {
            $attachment->deleteFile();

            return response()->json([
                'success' => true,
                'message' => 'Fichier supprimé avec succès.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la suppression du fichier.',
                'details' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Liste les attachements d'une réunion
     */
    public function index(Meeting $meeting): JsonResponse
    {
        $this->authorizeAttachmentAccess($meeting);

        $attachments = $meeting->attachments()
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (Attachment $a) => [
                'id' => $a->id,
                'filename' => $a->filename,
                'path' => $a->path,
                'url' => $a->url,
                'size' => $a->formatted_size,
                'icon' => $a->icon,
                'extension' => $a->extension,
                'mime_type' => $a->mime_type,
                'created_at' => $a->created_at->toIso8601String(),
            ]);

        return response()->json([
            'attachments' => $attachments,
        ]);
    }
}

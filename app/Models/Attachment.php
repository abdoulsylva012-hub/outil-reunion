<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Attachment extends Model
{
    use HasFactory;

    protected $table = 'attachments';

    protected $fillable = [
        'reunion_id',
        'filename',
        'path',
        'mime_type',
        'size',
    ];

    protected $casts = [
        'size' => 'integer',
    ];

    public function meeting()
    {
        return $this->belongsTo(Meeting::class, 'reunion_id');
    }

    /**
     * Obtient l'extension du fichier
     */
    public function getExtensionAttribute(): string
    {
        return pathinfo($this->filename, PATHINFO_EXTENSION);
    }

    /**
     * Obtient l'icône selon le type de fichier
     */
    public function getIconAttribute(): string
    {
        $extension = $this->getExtensionAttribute();

        return match ($extension) {
            'pdf' => '📄',
            'doc', 'docx' => '📝',
            'jpg', 'jpeg', 'png' => '🖼️',
            default => '📎',
        };
    }

    /**
     * Obtient la taille formatée en humain
     */
    public function getFormattedSizeAttribute(): string
    {
        $bytes = $this->size;
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));

        return round($bytes, 2) . ' ' . $units[$pow];
    }

    /**
     * Supprime le fichier du stockage et la base de données
     */
    public function deleteFile(): bool
    {
        if (Storage::disk('public')->exists($this->path)) {
            Storage::disk('public')->delete($this->path);
        }

        return $this->delete();
    }

    /**
     * Obtient l'URL du fichier
     */
    public function getUrlAttribute(): string
    {
        return Storage::disk('public')->url($this->path);
    }
}

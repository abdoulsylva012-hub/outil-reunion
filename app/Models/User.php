<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role'])]

#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable

{

    public const ROLE_ADMIN = 'admin';
    public const ROLE_ORGANISATEUR = 'organisateur';
    public const ROLE_PARTICIPANT = 'participant';

    public static function roleLabels(): array
    {
        return [
            self::ROLE_ADMIN => 'Admin',
            self::ROLE_ORGANISATEUR => 'Organisateur',
            self::ROLE_PARTICIPANT => 'Participant',
        ];
    }


    public function getRoleLabel(): string
    {

        $labels = self::roleLabels();

        return $labels[$this->role] ?? ucfirst((string) $this->role);
    }

    protected $appends = ['role_label'];

    public function getRoleLabelAttribute(): string
    {
        return $this->getRoleLabel();
    }


    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}

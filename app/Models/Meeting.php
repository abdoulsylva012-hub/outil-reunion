<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Meeting extends Model
{
    use HasFactory;

    protected $table = 'reunion';

    protected $fillable = [
        'titre',
        'agenda',
        'organizer_id',
        'duration_minutes',
        'status',
        'deadline_vote',
        'salle_id',
        'final_slot_id',
    ];

    public const STATUS_DRAFT = 'BROUILLON';
    public const STATUS_VOTING = 'EN_VOTE';
    public const STATUS_CONFIRMED = 'CONFIRMER';

    public function organizer()
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }


    public function horaires()
    {
        return $this->hasMany(Horaire::class, 'reunion_id');
    }

    public function members()
    {
        return $this->belongsToMany(User::class, 'membre_reunion', 'reunion_id', 'user_id')->withTimestamps();
    }

    public function finalSlot()
    {
        return $this->belongsTo(Horaire::class, 'final_slot_id');
    }

    public function roomBookings()
    {
        return $this->hasMany(RoomBooking::class, 'reunion_id');
    }

    public function salle()
    {
        return $this->belongsTo(Salle::class, 'salle_id');
    }

    public function attachments()
    {
        return $this->hasMany(Attachment::class, 'reunion_id');
    }
}


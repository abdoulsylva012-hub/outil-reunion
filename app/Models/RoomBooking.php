<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RoomBooking extends Model
{
    use HasFactory;

    protected $table = 'room_bookings';

    protected $fillable = [
        'reunion_id',
        'salle_id',
        'horaire_id',
    ];

    public function meeting()
    {
        return $this->belongsTo(Meeting::class, 'reunion_id');
    }

    public function salle()
    {
        return $this->belongsTo(Salle::class, 'salle_id');
    }

    public function horaire()
    {
        return $this->belongsTo(Horaire::class, 'horaire_id');
    }
}


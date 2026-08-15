<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    use HasFactory;

    protected $table = 'reservation';

    protected $fillable = [
        'reunion_id',
        'horaire_id',
        'user_id',
        'vote',
    ];

    public function meeting()
    {
        return $this->belongsTo(Meeting::class, 'reunion_id');
    }

    public function horaire()
    {
        return $this->belongsTo(Horaire::class, 'horaire_id');
    }

    public function voter()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}


<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Horaire extends Model
{
    use HasFactory;

    protected $table = 'horaire';

    protected $fillable = [
        'reunion_id',
        'debut_a',
        'termine_a',
    ];

    public function meeting()
    {
        return $this->belongsTo(Meeting::class, 'reunion_id');
    }
}


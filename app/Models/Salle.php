<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;

class Salle extends Model
{
    use HasFactory;

    protected $table = 'salle';

    #[Fillable(['nom', 'localisation', 'capacite', 'notes'])]
    protected $fillable = ['nom', 'localisation', 'capacite', 'notes'];
}


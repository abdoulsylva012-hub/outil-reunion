<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\SalleStoreRequest;
use App\Http\Requests\SalleUpdateRequest;
use App\Models\Salle;
use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Models\User;

class RoomController extends Controller
{
    private function ensureAdmin(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->role === User::ROLE_ADMIN, 403);
    }

    public function index(Request $request)
    {
        $salles = Salle::query()->orderBy('id', 'desc')->get();

        return Inertia::render('Salles/Index', [
            'salles' => $salles,
            'isAdmin' => auth()->check() && auth()->user()->role === User::ROLE_ADMIN,
        ]);
    }

    public function create()
    {
        $this->ensureAdmin();
        return Inertia::render('Salles/Index', [
            'salles' => Salle::orderBy('id', 'desc')->get(),
            'isAdmin' => true,
            'editing' => null,
        ]);
    }

    public function store(SalleStoreRequest $request)
    {
        $this->ensureAdmin();

        $data = $request->validated();
        Salle::create($data);

        return redirect()->route('salles.index');
    }

    public function edit(Salle $salle)
    {
        $this->ensureAdmin();

        return Inertia::render('Salles/Index', [
            'salles' => Salle::orderBy('id', 'desc')->get(),
            'isAdmin' => true,
            'editing' => $salle,
        ]);
    }

    public function update(SalleUpdateRequest $request, Salle $salle)
    {
        $this->ensureAdmin();

        $salle->update($request->validated());

        return redirect()->route('salles.index');
    }

    public function destroy(Salle $salle)
    {
        $this->ensureAdmin();

        $salle->delete();

        return redirect()->route('salles.index');
    }
}


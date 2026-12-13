<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\JoueurResource;
use App\Models\Equipe;
use App\Models\Joueur;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class JoueurController extends Controller
{
public function index(Request $request)
{
    return JoueurResource::collection(
        Joueur::query()
            ->orderByDesc('idJoueurs')
            ->paginate(100)
    );
}

    public function show(Joueur $joueur): JoueurResource
    {
        return new JoueurResource($joueur->load('equipe:idEquipe,nom'));
    }

   /* public function store(Request $request)
    {
        Gate::authorize('create', Joueur::class);

        $data = $request->validate([
            'nom' => ['required', 'string', 'max:45'],
            'prénom' => ['required', 'string', 'max:45'],
            'email' => ['required', 'email', 'max:255'],
            'numero' => ['required', 'integer', 'min:1'],
            'age' => ['required', 'integer', 'min:1', 'max:100'],
            'sexe' => ['required', 'string', 'max:45'],
        ]);

        $user = User::query()
            ->where('email', $data['email'])
            ->whereDoesntHave('joueur')
            ->first();

        $joueur = Joueur::create([
            ...$data,
            'idEquipe' => null,
            'division' => null,
            'user_id' => $user?->id,
            'created_by' => $request->user()->id,
        ]);

        return (new JoueurResource($joueur))->response()->setStatusCode(201);
    }*/
        
public function store(Request $request, Equipe $equipe)
{
    Gate::authorize('update', $equipe);

    $data = $request->validate([
        'nom' => 'required|string|max:45',
        'prenom' => 'required|string|max:45',
        'numero' => 'required|integer|min:1',
        'age' => 'required|integer|min:1|max:100',
        'sexe' => 'required|string|max:45',
    ]);

    $joueur = Joueur::create([
        'nom' => $data['nom'],
        'prénom' => $data['prenom'],
        'numero' => $data['numero'],
        'age' => $data['age'],
        'sexe' => $data['sexe'],
        'idEquipe' => $equipe->idEquipe,
        'division' => $equipe->Division,
        'user_id' => null,
        'created_by' => $request->user()->id,
    ]);

    return response()->json([
        'message' => 'Joueur ajouté avec succès',
        'data' => new JoueurResource($joueur),
    ], 201);
}

  

    public function retirer(Joueur $joueur): JoueurResource
{
    Gate::authorize('update', $joueur);
    $joueur->update(['idEquipe' => null]);
    return new JoueurResource($joueur->load('equipe:idEquipe,nom'));
}

public function destroy(Joueur $joueur)
{
    Gate::authorize('delete', $joueur);
    $joueur->delete();
    return response()->noContent();
}
}

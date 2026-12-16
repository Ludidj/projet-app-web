<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Entrainement;
use App\Http\Resources\EntrainementResource;
use Illuminate\Http\Request;

class EntrainementController extends Controller
{
    // Lire tous les entrainements
    public function index()
    {
        $entrainements = Entrainement::with('equipe')->get();

        return EntrainementResource::collection($entrainements);
    }

    // Ajouter un entrainement
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nomEntrainement' => 'required|string|max:255',
            'idEquipe' => 'required|exists:Equipe,idEquipe',
            'descEntrainement' => 'required|string',
            'heure' => 'required|string|max:45',
            'frequence' => 'required|string|max:45',
        ]);

        $entrainement = Entrainement::create($validated);

        $entrainement->load('equipe');

        return new EntrainementResource($entrainement);
    }

    // Lire un entrainement précis
    public function show(string $id)
    {
        $entrainement = Entrainement::with('equipe')
            ->findOrFail($id);

        return new EntrainementResource($entrainement);
    }

    // Modifier un entrainement
    public function update(Request $request, string $id)
    {
        $entrainement = Entrainement::findOrFail($id);

        $validated = $request->validate([
            'nomEntrainement' => 'sometimes|required|string|max:255',
            'idEquipe' => 'sometimes|required|exists:Equipe,idEquipe',
            'descEntrainement' => 'sometimes|required|string',
            'heure' => 'sometimes|required|string|max:45',
            'frequence' => 'sometimes|required|string|max:45',
        ]);

        $entrainement->update($validated);

        $entrainement->load('equipe');

        return new EntrainementResource($entrainement);
    }

    // Supprimer un entrainement
    public function destroy(string $id)
    {
        $entrainement = Entrainement::findOrFail($id);

        $entrainement->delete();

        return response()->json([
            'message' => 'Entrainement supprimé avec succès.'
        ]);
    }
}

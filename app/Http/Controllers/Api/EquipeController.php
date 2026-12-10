<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EquipeResource;
use App\Models\Equipe;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class EquipeController extends Controller
{
    public function index()
    {
        $equipes = Equipe::query()
            ->with(['sport:idSports,nomSport'])
            ->orderBy('nom')
            ->paginate(10);

        return EquipeResource::collection($equipes);
    }

    public function mesEquipes(Request $request)
    {
        $equipes = Equipe::query()
            ->where('user_id', $request->user()->id)
            ->with(['sport:idSports,nomSport'])
            ->orderBy('nom')
            ->paginate(10);

        return EquipeResource::collection($equipes);
    }

    public function show(Equipe $equipe): EquipeResource
    {
        $equipe->load(['sport:idSports,nomSport', 'joueurs']);

        return new EquipeResource($equipe);
    }

    public function store(Request $request)
    {
        Gate::authorize('create', Equipe::class);

        $data = $request->validate([
            'idSport' => ['required', 'integer', 'exists:sports,idSports'],
            'nom' => ['required', 'string', 'max:45'],
            'Division' => ['nullable', 'integer', 'min:1'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $path = $request->file('image')?->store('equipes', 'public');

        $equipe = Equipe::create([
            'idSport' => $data['idSport'],
            'nom' => $data['nom'],
            'Division' => $data['Division'] ?? null,
            'image_path' => $path,
            'user_id' => $request->user()->id,
        ]);

        $equipe->load(['sport:idSports,nomSport', 'joueurs']);

        return (new EquipeResource($equipe))
            ->additional([
                'message' => 'Équipe créée avec succès',
            ])
            ->response()
            ->setStatusCode(201);
    }

    public function update(Request $request, Equipe $equipe): EquipeResource
    {
        Gate::authorize('update', $equipe);

        $data = $request->validate([
            'idSport' => ['sometimes', 'required', 'integer', 'exists:sports,idSports'],
            'nom' => ['sometimes', 'required', 'string', 'max:45'],
            'Division' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'image' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $oldPath = $equipe->image_path;
        $newPath = $request->file('image')?->store('equipes', 'public');

        if ($newPath) {
            $data['image_path'] = $newPath;
        }

        $equipe->update($data);

        if ($newPath && $oldPath) {
            Storage::disk('public')->delete($oldPath);
        }

        $equipe->load(['sport:idSports,nomSport', 'joueurs']);

        return new EquipeResource($equipe);
    }

    public function destroy(Equipe $equipe)
    {
        Gate::authorize('delete', $equipe);

        $image = $equipe->image_path;

        $equipe->delete();

        if ($image) {
            Storage::disk('public')->delete($image);
        }

        return response()->noContent();
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Equipe;
use App\Models\Sport;
use App\Models\Joueur;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Throwable;
use App\Http\Requests\EnregistrerEquipeRequest;
use Illuminate\Support\Facades\Gate;

class EquipeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $equipes = Equipe::query()
            ->with('sport')
            ->paginate(10);

        return view('Equipes.index', compact('equipes'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        $sports = Sport::all();

        return view('Equipes.create', compact('sports'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(EnregistrerEquipeRequest $request): RedirectResponse
    {
        $data = $request->safe()->except('image');

        $path = $request->file('image')
            ?->store('equipes', 'public');

        try {
            $equipe = Equipe::create([
                ...$data,
                'image_path' => $path,
                'user_id' => $request->user()->id,
            ]);
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }

        return redirect()
            ->route('equipe.show', $equipe)
            ->with('status', 'Équipe créée.');
    }

    /**
     * Display the specified resource.
     */
 /**
 * Display the specified resource.
 */
public function show(Request $request, Equipe $equipe): View|JsonResponse
{
    $equipe->load(['sport', 'joueurs']);

    if ($request->expectsJson()) {
        return response()->json([
            ...$equipe->toArray(),
            'image_url' => $equipe->image_path
                ? Storage::disk('public')->url($equipe->image_path)
                : null,
            'links' => [
                'show' => route('equipe.show', $equipe),
            ],
        ]);
    }

    $joueursDisponibles = Joueur::whereNull('idEquipe')->get();

    return view('Equipes.show', compact('equipe', 'joueursDisponibles'));
}
    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Equipe $equipe): View
    {
        Gate::authorize('update', $equipe);

        $sports = Sport::all();

        return view('Equipes.edit', compact('equipe', 'sports'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(
        EnregistrerEquipeRequest $request,
        Equipe $equipe
    ): RedirectResponse {
        Gate::authorize('update', $equipe);

        $data = $request->safe()->except('image');
        $newPath = $request->file('image')?->store('equipes', 'public');
        $oldPath = $equipe->image_path;

        try {
            $equipe->update([
                ...$data,
                ...($newPath ? ['image_path' => $newPath] : []),
            ]);
        } catch (Throwable $exception) {
            if ($newPath) {
                Storage::disk('public')->delete($newPath);
            }

            throw $exception;
        }

        if ($newPath && $oldPath) {
            Storage::disk('public')->delete($oldPath);
        }

        return redirect()
            ->route('equipe.show', $equipe)
            ->with('status', 'Équipe modifiée.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Equipe $equipe): RedirectResponse
    {
        Gate::authorize('delete', $equipe);

        $image = $equipe->image_path;

        $equipe->delete();

        if ($image) {
            Storage::disk('public')->delete($image);
        }

        return redirect()
            ->route('equipe.index')
            ->with('status', 'Équipe supprimée.');
    }
}

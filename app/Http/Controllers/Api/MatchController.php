<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MatchResource;
use App\Models\Match1;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class MatchController extends Controller
{
    public function index()
    {
        return MatchResource::collection(
            Match1::query()->with(['equipe:idEquipe,nom', 'adversaire:idEquipe,nom'])
                ->orderBy('date')->paginate(10)
        );
    }

    public function show(Match1 $match): MatchResource
    {
        return new MatchResource($match->load(['equipe:idEquipe,nom', 'adversaire:idEquipe,nom']));
    }

    public function store(Request $request): MatchResource|JsonResponse
    {
        $data = $this->validatedMatch($request);
        Gate::authorize('create', [Match1::class, $data['idEquipe']]);
        unset($data['idSport']);
        $data['statut'] = 'a_venir';

        $match = Match1::create($data);
        $match->load(['equipe:idEquipe,nom', 'adversaire:idEquipe,nom']);

        return (new MatchResource($match))->response()->setStatusCode(201);
    }

    public function update(Request $request, Match1 $match)
    {
        Gate::authorize('update', $match);

        $data = $request->validate([
            'statut' => ['required', Rule::in(['a_venir', 'annule'])],
        ]);

        $match->update($data);

        return new MatchResource($match->load(['equipe:idEquipe,nom', 'adversaire:idEquipe,nom']));
    }

    private function validatedMatch(Request $request): array
    {
        return $request->validate([
            'idSport' => ['required', 'exists:sports,idSports'],
            'idEquipe' => [
                'required',
                Rule::exists('equipe', 'idEquipe')->where('idSport', $request->input('idSport')),
            ],
            'idAdversaire' => [
                'required',
                'different:idEquipe',
                Rule::exists('equipe', 'idEquipe')->where('idSport', $request->input('idSport')),
            ],
            'date' => ['required', 'date', 'after_or_equal:today'],
            'Lieu' => ['required', 'string', 'max:100'],
            'heure' => ['required', 'date_format:H:i'],
        ]);
    }
}

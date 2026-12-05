<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SportResource;
use App\Models\Sport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SportController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return SportResource::collection(
            Sport::query()
                ->withCount('equipes')
                ->orderBy('nomSport')
                ->paginate(10)
        );
    }

    /**
     * Display the specified resource.
     */
    public function show(Sport $sport): SportResource
    {
        $sport->load([
            'equipes' => fn ($query) => $query->orderBy('nom'),
        ]);

        return new SportResource($sport);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        Gate::authorize('create', Sport::class);

        $data = $request->validate([
            'nomSport' => ['required', 'string', 'max:45'],
            'description' => ['nullable', 'string', 'max:45'],
        ]);

        $sport = Sport::create([
            ...$data,
            'created_by' => $request->user()->id,
        ]);

        $sport->loadCount('equipes');

        return (new SportResource($sport))
            ->response()
            ->setStatusCode(201);
    }
}

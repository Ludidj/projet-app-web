<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->idSports,
            'nom' => $this->nomSport,
            'description' => $this->description,
            'equipes_count' => $this->whenCounted('equipes'),
            'equipes' => $this->whenLoaded('equipes', fn () => $this->equipes
                ->map(fn ($equipe) => [
                    'id' => $equipe->idEquipe,
                    'nom' => $equipe->nom,
                    'division' => $equipe->Division,
                    'image_url' => $equipe->image_path
                        ? \Illuminate\Support\Facades\Storage::disk('public')->url($equipe->image_path)
                        : null,
                ])
                ->values()),
        ];
    }
}

<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class EquipeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->idEquipe,
            'nom' => $this->nom,
            'division' => $this->Division,
           'image_url' => $this->image_path
    ? Storage::disk('public')->url(
        preg_replace('/\.svg$/i', '.png', $this->image_path)
    )
    : null,
            'sport' => $this->whenLoaded('sport', fn () => $this->sport ? [
                'id' => $this->sport->idSports,
                'nom' => $this->sport->nomSport,
            ] : null),
            'joueurs' => $this->whenLoaded('joueurs', fn () => $this->joueurs
                ->map(fn ($joueur) => [
                    'id' => $joueur->idJoueurs,
                    'nom' => $joueur->nom,
                    'prenom' => $joueur->{'prénom'},
                    'numero' => $joueur->numero,
                    'age' => $joueur->age,
                    'sexe' => $joueur->sexe,
                ])
                ->values()),
        ];
    }
}

<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MatchResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->idMatch,
            'date' => $this->date?->toDateString(),
            'heure' => $this->heure,
            'lieu' => $this->Lieu,
            'statut' => $this->statut,
            'score_equipe' => $this->scoreEquipe,
            'score_adversaire' => $this->scoreAdversair,
            'equipe' => $this->whenLoaded('equipe', fn () => $this->equipe ? [
                'id' => $this->equipe->idEquipe,
                'nom' => $this->equipe->nom,
            ] : null),
            'adversaire' => $this->whenLoaded('adversaire', fn () => $this->adversaire ? [
                'id' => $this->adversaire->idEquipe,
                'nom' => $this->adversaire->nom,
            ] : null),
        ];
    }
}

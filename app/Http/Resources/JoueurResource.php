<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JoueurResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idJoueurs' => $this->idJoueurs,
            'nom' => $this->nom,
            'prénom' => $this->{'prénom'},
            'numero' => $this->numero,
            'division' => $this->division,
            'age' => $this->age,
            'sexe' => $this->sexe,
            'idEquipe' => $this->idEquipe,
            'equipe' => $this->whenLoaded('equipe', fn () => $this->equipe ? [
                'id' => $this->equipe->idEquipe,
                'nom' => $this->equipe->nom,
            ] : null),
        ];
    }
}

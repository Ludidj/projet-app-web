<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EntrainementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idEntrainement' => $this->idEntrainement,
            'idEquipe' => $this->idEquipe,
            'heure' => $this->heure,
            'fréquence' => $this->fréquence,

            'equipe' => $this->whenLoaded('equipe'),
        ];
    }
}

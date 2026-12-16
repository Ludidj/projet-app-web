
<?php

use App\Http\Controllers\Api\EquipeController;
use App\Http\Controllers\Api\JoueurController;
use App\Http\Controllers\Api\MatchController;
use App\Http\Controllers\Api\SessionTokenController;
use App\Http\Controllers\Api\SportController;
use App\Http\Controllers\Api\EntrainementController;

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureManager;
use App\Http\Middleware\FirebaseAuthenticate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('session/firebase', [SessionTokenController::class, 'firebase'])
    ->middleware('throttle:6,1')
    ->name('api.session.firebase');

Route::get('equipes', [EquipeController::class, 'index'])
    ->middleware('throttle:60,1')
    ->name('api.equipes.index');

Route::get('equipes/{equipe}', [EquipeController::class, 'show'])
    ->middleware('throttle:60,1')
    ->whereNumber('equipe')
    ->name('api.equipes.show');

Route::get('sports', [SportController::class, 'index'])
    ->middleware('throttle:60,1')
    ->name('api.sports.index');

Route::get('sports/{sport}', [SportController::class, 'show'])
    ->middleware('throttle:60,1')
    ->whereNumber('sport')
    ->name('api.sports.show');

Route::middleware([
    FirebaseAuthenticate::class,
    'throttle:60,1'
])->group(function () {

    Route::get('mes-equipes', [EquipeController::class, 'mesEquipes'])
        ->name('api.equipes.mine');

        

    Route::get('me', function (Request $request) {
        return response()->json([
            'user' => [
                'id' => $request->user()->id,
                'name' => $request->user()->name,
                'role' => $request->user()->role,
            ],
        ]);
    });

    Route::post('logout', function () {
        return response()->json([
            'message' => 'Déconnectez-vous avec Firebase sur Android.'
        ]);
    });

    Route::get('joueurs', [JoueurController::class, 'index'])
        ->name('api.joueurs.index');

    Route::get('joueurs/{joueur}', [JoueurController::class, 'show'])
        ->whereNumber('joueur')
        ->name('api.joueurs.show');

    Route::get('matchs', [MatchController::class, 'index'])
        ->name('api.matchs.index');

    Route::get('matchs/{match}', [MatchController::class, 'show'])
        ->whereNumber('match')
        ->name('api.matchs.show');

    /*Route::middleware(EnsureAdmin::class)->group(function () {
        Route::post('sports', [SportController::class, 'store'])
            ->name('api.sports.store');*/

            Route::middleware(EnsureAdmin::class)->group(function () {

    // Ajouter un sport
    Route::post('sports', [SportController::class, 'store'])
        ->name('api.sports.store');

    // Modifier un sport
    Route::put('sports/{sport}', [SportController::class, 'update'])
        ->whereNumber('sport')
        ->name('api.sports.update');

    Route::patch('sports/{sport}', [SportController::class, 'update'])
        ->whereNumber('sport')
        ->name('api.sports.update.patch');

    // Supprimer un sport
    Route::delete('sports/{sport}', [SportController::class, 'destroy'])
        ->whereNumber('sport')
        ->name('api.sports.destroy');
});

       
   

    Route::middleware(EnsureManager::class)->group(function () {
        Route::post('equipes', [EquipeController::class, 'store'])
            ->name('api.equipes.store');

        Route::put('equipes/{equipe}', [EquipeController::class, 'update'])
            ->whereNumber('equipe')
            ->name('api.equipes.update');

        Route::patch('equipes/{equipe}', [EquipeController::class, 'update'])
            ->whereNumber('equipe')
            ->name('api.equipes.update.patch');

        Route::delete('equipes/{equipe}', [EquipeController::class, 'destroy'])
            ->whereNumber('equipe')
            ->name('api.equipes.destroy');

       Route::post('equipes/{equipe}/joueurs', [JoueurController::class, 'store'])
    ->whereNumber('equipe')
    ->name('api.equipes.joueurs.store');

        Route::patch('joueurs/{joueur}/equipe', [JoueurController::class, 'retirer'])
            ->whereNumber('joueur')
            ->name('api.joueurs.retirer');

        Route::delete('joueurs/{joueur}', [JoueurController::class, 'destroy'])
            ->whereNumber('joueur')
            ->name('api.joueurs.destroy');

        Route::post('matchs', [MatchController::class, 'store'])
            ->name('api.matchs.store');

        Route::patch('matchs/{match}', [MatchController::class, 'update'])
            ->whereNumber('match')
            ->name('api.matchs.update');

        Route::apiResource(
        'entrainements',
        EntrainementController::class
);

      
    });

    
});


Route::apiResource(
    'entrainements',
    EntrainementController::class
);
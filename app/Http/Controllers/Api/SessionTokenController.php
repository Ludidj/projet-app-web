<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Kreait\Firebase\Factory;
use Throwable;

class SessionTokenController extends Controller
{
    public function firebase(Request $request)
    {
        $firebaseToken = $request->bearerToken();

        if (!$firebaseToken) {
            return response()->json([
                'message' => 'Jeton Firebase manquant.'
            ], 401);
        }

        try {
            $auth = (new Factory)
                ->withServiceAccount(config('firebase.credentials'))
                ->createAuth();

            $claims = $auth->verifyIdToken($firebaseToken)->claims();

            $email = $claims->get('email');

            if (!$email || !$claims->get('email_verified', false)) {
                return response()->json([
                    'message' => 'Adresse courriel Firebase non vérifiée.'
                ], 401);
            }

            $email = Str::lower(trim($email));

            $user = User::firstOrNew(['email' => $email]);

            if (!$user->exists) {
                $user->name = $claims->get('name') ?: Str::before($email, '@');
                $user->password = Str::random(64);
                $user->email_verified_at = now();
                $user->role = User::ROLE_MANAGER;
                $user->save();
            }

            return response()->json([
                'message' => 'Authentification réussie.',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'role' => $user->role,
                    'email' => $user->email,
                ],
            ]);

        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'message' => 'Jeton Firebase invalide.'
            ], 401);
        }
    }
}

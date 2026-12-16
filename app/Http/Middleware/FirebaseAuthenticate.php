<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Kreait\Firebase\Factory;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class FirebaseAuthenticate
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json([
                'message' => 'Token Firebase manquant.'
            ], 401);
        }

        try {
            $firebase = (new Factory)
                ->withServiceAccount(config('firebase.credentials'))
                ->createAuth();

            $verifiedToken = $firebase->verifyIdToken($token);
            $claims = $verifiedToken->claims();

            $email = $claims->get('email');
            $emailVerified = $claims->get('email_verified', false);

            if (!$email || !$emailVerified) {
                return response()->json([
                    'message' => 'Adresse courriel Firebase non vérifiée.'
                ], 401);
            }

            $email = Str::lower(trim($email));
            $user = User::firstOrNew(['email' => $email]);
            $isNewUser = !$user->exists;

            if ($isNewUser) {
                $user->name = $claims->get('name') ?: Str::before($email, '@');
                $user->password = Str::random(64);
                $user->email_verified_at = now();
            }

            if ($isNewUser || $user->role !== User::ROLE_MANAGER) {
                $user->forceFill(['role' => User::ROLE_MANAGER])->save();
            }

            Auth::setUser($user);
            $request->setUserResolver(fn () => $user);

            return $next($request);

        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'message' => 'Token Firebase invalide.'
            ], 401);
        }
    }
}

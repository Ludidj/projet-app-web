<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;
use Kreait\Firebase\Factory;
use Illuminate\Support\Str;
use Throwable;

class SessionTokenController extends Controller
{
    public function store(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();
        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Identifiants invalides.'],
            ]);
        }

        return response()->json([
            'token' => $user->createToken('api-client', ['*'], now()->addDay())->plainTextToken,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role,
            ],
        ]);
    }

    public function firebase(Request $request)
    {
        $firebaseToken = $request->bearerToken();

        if (!$firebaseToken) {
            return response()->json(['message' => 'Jeton Firebase manquant.'], 401);
        }

        try {
            $auth = (new Factory)
                ->withServiceAccount(config('firebase.credentials'))
                ->createAuth();
            $claims = $auth->verifyIdToken($firebaseToken)->claims();
            $email = $claims->get('email');

            if (!$email || !$claims->get('email_verified', false)) {
                return response()->json(['message' => 'Adresse courriel Firebase non vérifiée.'], 401);
            }

            $email = Str::lower(trim($email));
            $user = User::firstOrNew(['email' => $email]);

            if (!$user->exists) {
                $user->name = $claims->get('name') ?: Str::before($email, '@');
                $user->password = Str::random(64);
                $user->email_verified_at = now();
            }

            $user->forceFill(['role' => User::ROLE_MANAGER])->save();

            return response()->json([
                'token' => $user->createToken('android-app', ['*'], now()->addDay())->plainTextToken,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'role' => $user->role,
                ],
            ]);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['message' => 'Jeton Firebase invalide.'], 401);
        }
    }
    public function destroy(Request $request)
    {
        $plainTextToken = $request->bearerToken();
        if ($plainTextToken) {
            PersonalAccessToken::findToken($plainTextToken)?->delete();
        }

        $token = $request->user()->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        } elseif ($request->hasSession() && Auth::guard('web')->check()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->noContent();
    }
}

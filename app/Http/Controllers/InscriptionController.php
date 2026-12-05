<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Validation\ValidationException;
use Illuminate\Auth\Events\Registered;
use App\Models\Joueur;


class InscriptionController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'confirmed', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);


        $captchaConfigured = filled(config('services.recaptcha.site_key'))
            && filled(config('services.recaptcha.secret_key'));

        if ($captchaConfigured) {
            $token = $request->validate([
                'g-recaptcha-response' => ['required', 'string'],
            ])['g-recaptcha-response'];

            try {
                $verification = Http::asForm()->timeout(5)->post(
                    'https://www.google.com/recaptcha/api/siteverify',
                    [
                        'secret' => config('services.recaptcha.secret_key'),
                        'response' => $token,
                    ]
                );
            } catch (ConnectionException $e) {
                throw ValidationException::withMessages([
                    'g-recaptcha-response' => 'La vérification a échoué. Réessayez.',
                ]);
            }

            if (! $verification->successful() || $verification->json('success') !== true) {
                throw ValidationException::withMessages([
                    'g-recaptcha-response' => 'Veuillez refaire la vérification.',
                ]);
            }
        }

$user = User::create($data);

// Associer le compte au joueur qui possède le même courriel
$joueur = Joueur::where('email', $user->email)->first();

if ($joueur) {
    $joueur->user_id = $user->id;
    $joueur->save();
}

event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('equipe.index');
    }
}

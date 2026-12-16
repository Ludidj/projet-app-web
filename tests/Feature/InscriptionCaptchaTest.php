<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InscriptionCaptchaTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_page_inscription_affiche_le_captcha_quand_une_cle_est_configuree(): void
    {
        config([
            'services.recaptcha.site_key' => 'cle-publique-test',
            'services.recaptcha.secret_key' => 'cle-privee-test',
        ]);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('class="g-recaptcha" data-sitekey="cle-publique-test"', false)
            ->assertDontSee(__('interface.recaptcha_unavailable'));
    }

    public function test_la_page_inscription_ne_montre_pas_de_captcha_sans_configuration(): void
    {
        config([
            'services.recaptcha.site_key' => null,
            'services.recaptcha.secret_key' => null,
        ]);

        $this->get(route('register'))
            ->assertOk()
            ->assertDontSee('class="g-recaptcha"', false);
    }

    public function test_l_inscription_fonctionne_sans_captcha_configure(): void
    {
        config([
            'services.recaptcha.site_key' => null,
            'services.recaptcha.secret_key' => null,
        ]);

        $this->post(route('register.store'), [
            'name' => 'Compte test',
            'email' => 'sans-captcha@example.test',
            'email_confirmation' => 'sans-captcha@example.test',
            'password' => 'mot-de-passe-test',
            'password_confirmation' => 'mot-de-passe-test',
        ])->assertRedirect(route('equipe.index'));

        $this->assertDatabaseHas('users', ['email' => 'sans-captcha@example.test']);
    }

    public function test_un_captcha_refuse_empeche_l_inscription(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://www.google.com/recaptcha/api/siteverify' => Http::response(['success' => false], 200),
        ]);

        $this->post(route('register.store'), [
            'name' => 'Compte test',
            'email' => 'refus@example.test',
            'email_confirmation' => 'refus@example.test',
            'password' => 'mot-de-passe-test',
            'password_confirmation' => 'mot-de-passe-test',
            'g-recaptcha-response' => 'jeton-test',
        ])->assertSessionHasErrors('g-recaptcha-response');

        $this->assertDatabaseMissing('users', ['email' => 'refus@example.test']);
    }
}

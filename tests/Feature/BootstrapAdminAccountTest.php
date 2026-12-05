<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BootstrapAdminAccountTest extends TestCase
{
    public function test_la_commande_cree_un_compte_administrateur_depuis_la_configuration(): void
    {
        config([
            'services.bootstrap_admin.name' => 'Admin du site',
            'services.bootstrap_admin.email' => 'admin@example.test',
            'services.bootstrap_admin.password' => 'mot-de-passe-securise',
        ]);

        $this->artisan('sportmanager:bootstrap-admin')->assertSuccessful();

        $admin = User::where('email', 'admin@example.test')->firstOrFail();
        $this->assertSame(User::ROLE_ADMIN, $admin->role);
        $this->assertSame('Admin du site', $admin->name);
        $this->assertTrue(Hash::check('mot-de-passe-securise', $admin->password));
        $this->assertNotNull($admin->email_verified_at);
    }

    public function test_la_commande_eleve_un_compte_existant_au_role_administrateur(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@example.test',
            'role' => User::ROLE_MEMBER,
        ]);
        config([
            'services.bootstrap_admin.name' => 'Administrateur',
            'services.bootstrap_admin.email' => 'admin@example.test',
            'services.bootstrap_admin.password' => 'nouveau-mot-de-passe-securise',
        ]);

        $this->artisan('sportmanager:bootstrap-admin')->assertSuccessful();

        $user->refresh();
        $this->assertSame(User::ROLE_ADMIN, $user->role);
        $this->assertTrue(Hash::check('nouveau-mot-de-passe-securise', $user->password));
    }
}

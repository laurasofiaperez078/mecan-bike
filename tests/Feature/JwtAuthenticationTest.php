<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class JwtAuthenticationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'jwt.secret' => str_repeat('a', 64),
            'auth.providers.users.model' => Usuario::class,
        ]);

        Schema::create('usuarios', function (Blueprint $table): void {
            $table->id('id_usuario');
            $table->string('nombre');
            $table->string('documento')->unique();
            $table->string('usuario')->unique();
            $table->string('clave');
            $table->string('rol');
            $table->boolean('activo');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function test_user_can_login_and_access_a_protected_endpoint(): void
    {
        $user = $this->createUser();

        $login = $this->postJson('/api/auth/login', [
            'usuario' => $user->usuario,
            'clave' => 'correct-horse',
        ])->assertOk()->assertJsonPath('token_type', 'bearer');

        $this->withToken($login->json('access_token'))
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.id_usuario', $user->id_usuario)
            ->assertJsonMissingPath('user.clave');
    }

    public function test_protected_resources_reject_requests_without_a_token(): void
    {
        $this->getJson('/api/productos')->assertUnauthorized();
    }

    public function test_login_rejects_invalid_credentials_and_inactive_accounts(): void
    {
        $this->createUser(['activo' => false]);

        $this->postJson('/api/auth/login', [
            'usuario' => 'mecanico',
            'clave' => 'correct-horse',
        ])->assertUnauthorized();

        $this->postJson('/api/auth/login', [
            'usuario' => 'mecanico',
            'clave' => 'wrong-password',
        ])->assertUnauthorized();
    }

    public function test_user_creation_hashes_the_password_and_requires_admin(): void
    {
        $admin = $this->createUser(['rol' => 'admin']);
        $adminToken = $this->postJson('/api/auth/login', [
            'usuario' => $admin->usuario,
            'clave' => 'correct-horse',
        ])->json('access_token');

        $this->withToken($adminToken)->postJson('/api/usuarios', [
            'nombre' => 'Nuevo usuario',
            'documento' => 'DOC-2',
            'usuario' => 'nuevo',
            'clave' => 'another-password',
            'rol' => 'mecanico',
            'activo' => true,
        ])->assertCreated()
            ->assertJsonMissingPath('clave');

        $created = Usuario::where('usuario', 'nuevo')->firstOrFail();
        $this->assertTrue(Hash::check('another-password', $created->clave));

        $user = $this->createUser([
            'documento' => 'DOC-3',
            'usuario' => 'ordinary',
        ]);
        $userToken = $this->postJson('/api/auth/login', [
            'usuario' => $user->usuario,
            'clave' => 'correct-horse',
        ])->json('access_token');

        $this->withToken($userToken)->getJson('/api/usuarios')->assertForbidden();
    }

    public function test_refresh_replaces_the_token_and_logout_invalidates_it(): void
    {
        $user = $this->createUser();
        $token = $this->postJson('/api/auth/login', [
            'usuario' => $user->usuario,
            'clave' => 'correct-horse',
        ])->json('access_token');

        $refreshed = $this->withToken($token)
            ->postJson('/api/auth/refresh')
            ->assertOk()
            ->json('access_token');

        $this->withToken($refreshed)->postJson('/api/auth/logout')->assertOk();
        Auth::forgetGuards();
        JWTAuth::setToken($refreshed);
        $this->assertFalse(JWTAuth::check());
    }

    private function createUser(array $attributes = []): Usuario
    {
        return Usuario::create(array_merge([
            'nombre' => 'Mecánico',
            'documento' => 'DOC-1',
            'usuario' => 'mecanico',
            'clave' => Hash::make('correct-horse'),
            'rol' => 'mecanico',
            'activo' => true,
        ], $attributes));
    }
}

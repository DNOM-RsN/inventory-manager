<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Session\TokenMismatchException;

uses(LazilyRefreshDatabase::class);

// ─── Helper ───────────────────────────────────────────────────────────────────

function createAuthUser(): User
{
    $role = Role::firstOrCreate(['name' => 'Admin']);

    return User::factory()->create([
        'role_id'   => $role->id,
        'is_active' => true,
    ]);
}

// ─── 1. Peticiones autenticadas con CSRF válido NO fallan con 419 ─────────────

it('las peticiones POST autenticadas no devuelven 419', function () {
    $user = createAuthUser();

    // El TestCase deshabilita CSRF por diseño: validamos que la petición
    // no devuelva 419 por ninguna otra razón (rol, sesión, etc.)
    $response = $this->actingAs($user)->post(route('tickets.store'), [
        'subject'     => 'Test ticket válido',
        'description' => 'Descripción de prueba',
        'priority'    => 'medium',
    ]);

    // Puede devolver 302 o 422 por validación, pero nunca 419
    expect($response->status())->not->toBe(419);
});

// ─── 2. La ruta /refresh-csrf devuelve un token CSRF válido ──────────────────

it('la ruta refresh-csrf devuelve un token cuando el usuario está autenticado', function () {
    $user = createAuthUser();

    $response = $this->actingAs($user)->get(route('csrf.refresh'));

    $response->assertSuccessful();
    expect(strlen($response->getContent()))->toBeGreaterThan(20);
});

it('la ruta refresh-csrf es accesible sin autenticación para refrescar antes del login', function () {
    $response = $this->get(route('csrf.refresh'));

    $response->assertSuccessful();
    expect(strlen($response->getContent()))->toBeGreaterThan(20);
});

it('la ruta refresh-csrf devuelve el mismo token que csrf_token() de Laravel', function () {
    $user = createAuthUser();

    $response = $this->actingAs($user)->get(route('csrf.refresh'));

    $response->assertSuccessful();
    // El token devuelto debe coincidir con el token de la sesión activa
    expect($response->getContent())->toBe(csrf_token());
});

// ─── 3. La página de login muestra alerta de sesión expirada ─────────────────

it('la página de login muestra alerta con flash "error" de sesión expirada', function () {
    $this->withoutVite();

    $response = $this->withSession([
        'error' => 'Tu sesión ha expirado por inactividad. Por favor, inicia sesión nuevamente.',
    ])->get(route('login'));

    $response->assertSuccessful();
    $response->assertSee('Sesión expirada');
    $response->assertSee('Tu sesión ha expirado por inactividad');
});

it('la página de login muestra alerta con querystring ?expired=1', function () {
    $this->withoutVite();

    $response = $this->get(route('login') . '?expired=1');

    $response->assertSuccessful();
    $response->assertSee('Tu sesión ha expirado por inactividad');
});

// ─── 4. La sesión está configurada correctamente desde .env ─────────────────

it('la configuración de session.lifetime es mayor a 30 minutos', function () {
    // Antes estaba hardcodeada a 30 (causaba expiraciones rápidas)
    // Ahora lee de SESSION_LIFETIME con default 120
    expect(config('session.lifetime'))->toBeGreaterThan(30);
});

it('la configuración de session.expire_on_close es false por defecto', function () {
    // Antes estaba hardcodeada a true (cerraba sesión al cerrar el navegador)
    // Ahora lee de SESSION_EXPIRE_ON_CLOSE con default false
    expect(config('session.expire_on_close'))->toBeFalse();
});

// ─── 5. El TokenMismatchException handler redirige al login ──────────────────

it('la ruta "login" existe como named route (prerrequisito del handler de TokenMismatch)', function () {
    // El handler en bootstrap/app.php hace redirect()->route('login')
    // Este test verifica que esa ruta existe para que el redirect funcione.
    $url = route('login');

    expect($url)->toContain('/login');
});

it('el handler de TokenMismatchException retorna JSON 419 para peticiones que esperan JSON', function () {
    $handler = app(\Illuminate\Contracts\Debug\ExceptionHandler::class);

    $request = \Illuminate\Http\Request::create('/tickets', 'POST');
    $request->headers->set('Accept', 'application/json');

    $response = $handler->render($request, new TokenMismatchException);

    expect($response->getStatusCode())->toBe(419);
    $data = json_decode($response->getContent(), true);
    expect($data)->toHaveKey('message');
});


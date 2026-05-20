<?php

use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;

/**
 * Crea un usuario administrador con los roles necesarios para autenticarse.
 */
function createAdminUser(): User
{
    $role = Role::firstOrCreate(['name' => 'Admin']);

    return User::factory()->create([
        'role_id' => $role->id,
        'is_active' => true,
    ]);
}

// ─── Tests de Creación ────────────────────────────────────────────────────────

it('bloquea la creación de un ticket si faltan los campos obligatorios', function () {
    $user = createAdminUser();

    actingAs($user)
        ->post(route('tickets.store'), [])
        ->assertSessionHasErrors(['subject', 'description', 'priority']);
});

it('crea un ticket correctamente con evidencia usando TicketService', function () {
    $user = createAdminUser();
    Storage::fake('public');

    $evidence = UploadedFile::fake()->image('evidencia.jpg');

    actingAs($user)->post(route('tickets.store'), [
        'subject' => 'Ticket Creado Desde Pest',
        'description' => 'Descripción de prueba integral para validar el servicio.',
        'priority' => 'high',
        'asset_type' => 'Domicilio',
        'evidence' => $evidence,
    ])->assertSessionHasNoErrors()->assertRedirect(route('tickets.index'));

    $ticket = Ticket::where('subject', 'Ticket Creado Desde Pest')->sole();

    expect($ticket->priority)->toBe('high')
        ->and($ticket->status)->toBe('open')
        ->and($ticket->user_id)->toBe($user->id);

    // Verificar que TicketService generó el mensaje con la evidencia adjunta
    $message = $ticket->messages()->first();
    expect($message)->not->toBeNull();
    expect($message->attachment_paths)->toBeArray()->not->toBeEmpty();

    $filePath = public_path($message->attachment_paths[0]);
    expect(Illuminate\Support\Facades\File::exists($filePath))->toBeTrue();

    if (Illuminate\Support\Facades\File::exists($filePath)) {
        Illuminate\Support\Facades\File::delete($filePath);
    }
});

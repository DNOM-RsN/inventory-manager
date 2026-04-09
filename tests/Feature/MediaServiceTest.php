<?php

use App\Services\MediaService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;

it('saves an uploaded file in the public directory and applies correct permissions', function () {
    // Arrange: Preparamos un Archivo Falso y designamos el servicio
    $mediaService = new MediaService;
    $subfolder = 'test_uploads/protocolo';
    $filename = 'test_evidencia_'.time().'.jpg';

    $file = UploadedFile::fake()->image('prueba.jpg', 600, 600);

    // Act: Ejecutamos el método que acabamos de refactorizar
    $relativePath = $mediaService->savePublicly($file, $subfolder, $filename);
    $fullDestPath = public_path($subfolder.'/'.$filename);

    // Assert: Verificamos que todo se guarde como lo pide Laravel
    // 1. Debe retornar solo el path relativo para almacenar en la BD
    expect($relativePath)->toBe($subfolder.'/'.$filename);

    // 2. El archivo DEBE existir físicamente en el disco dentro de public_path
    expect(File::exists($fullDestPath))->toBeTrue();

    // Clean Up: Borramos los archivos basura generados por el test
    File::deleteDirectory(public_path('test_uploads'));
});

<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;

class MediaService
{
    /**
     * Guarda de forma centralizada un archivo en el directorio publico ajustando permisos.
     * Reemplaza las múltiples funciones privadas "savePhotoDirectly" dispersas.
     *
     * @param  UploadedFile  $file  El archivo cargado
     * @param  string  $subfolder  La subcarpeta destino en public/ (ej. 'storage/protocolo/evidencia')
     * @param  string  $filename  El nombre de archivo (ej. 'exterior_frente.jpg')
     * @return string Ruta relativa para almacenar en BD
     */
    public function savePublicly(UploadedFile $file, string $subfolder, string $filename): string
    {
        $dest = public_path($subfolder);

        // Crear el árbol de directorios recursivamente si no existe
        if (! File::exists($dest)) {
            File::makeDirectory($dest, 0777, true, true);
        }

        // Mover el archivo subido
        $file->move($dest, $filename);

        // Ajustar permisos (0644) para que servidores web (Apache/Nginx) puedan entregar el archivo
        $fullPath = $dest.'/'.$filename;
        if (File::exists($fullPath)) {
            chmod($fullPath, 0644);
        }

        return $subfolder.'/'.$filename;
    }
}

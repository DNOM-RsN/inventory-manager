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

        if (! File::exists($dest)) {
            File::makeDirectory($dest, 0777, true, true);
        }

        $extension = strtolower($file->getClientOriginalExtension());

        // Si es una imagen, forzamos la extensión a .jpg en el filename
        if (in_array($extension, ['jpg', 'jpeg', 'png', 'webp']) && extension_loaded('gd')) {
            $filename = pathinfo($filename, PATHINFO_FILENAME).'.jpg';
        }

        $fullPath = $dest.'/'.$filename;

        // Si es una imagen, intentamos optimizarla y redimensionarla
        if (in_array($extension, ['jpg', 'jpeg', 'png', 'webp']) && extension_loaded('gd')) {
            try {
                $this->optimizeImage($file->getRealPath(), $fullPath, $extension);
            } catch (\Exception $e) {
                // Si falla la optimización por cualquier razón, movemos el original como fallback
                $file->move($dest, $filename);
            }
        } else {
            // Para otros archivos o si GD no está disponible, mover directamente
            $file->move($dest, $filename);
        }

        if (File::exists($fullPath)) {
            chmod($fullPath, 0644);
        }

        return $subfolder.'/'.$filename;
    }

    /**
     * Optimiza y redimensiona una imagen antes de guardarla.
     */
    private function optimizeImage(string $sourcePath, string $destinationPath, string $extension): void
    {
        $maxDimension = 1200; // Tamaño máximo en píxeles
        $quality = 75;       // Calidad de compresión

        // Cargar la imagen según su tipo
        $image = match ($extension) {
            'jpg', 'jpeg' => imagecreatefromjpeg($sourcePath),
            'png' => imagecreatefrompng($sourcePath),
            'webp' => imagecreatefromwebp($sourcePath),
            default => null,
        };

        if (! $image) {
            throw new \Exception('No se pudo cargar la imagen.');
        }

        // Obtener dimensiones originales
        $width = imagesx($image);
        $height = imagesy($image);

        // Calcular nuevas dimensiones manteniendo la relación de aspecto
        if ($width > $maxDimension || $height > $maxDimension) {
            if ($width > $height) {
                $newWidth = $maxDimension;
                $newHeight = (int) ($height * ($maxDimension / $width));
            } else {
                $newHeight = $maxDimension;
                $newWidth = (int) ($width * ($maxDimension / $height));
            }

            $canvas = imagecreatetruecolor($newWidth, $newHeight);

            // Preservar transparencia para PNG/WebP
            if (in_array($extension, ['png', 'webp'])) {
                imagealphablending($canvas, false);
                imagesavealpha($canvas, true);
            }

            imagecopyresampled($canvas, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
            imagedestroy($image);
            $image = $canvas;
        }

        // Guardar la imagen optimizada siempre como JPG
        imagejpeg($image, $destinationPath, $quality);

        imagedestroy($image);
    }
}

<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class MediaService
{
    /**
     * Guarda de forma centralizada un archivo en el directorio publico ajustando permisos.
     * Reemplaza las múltiples funciones privadas "savePhotoDirectly" dispersas.
     *
     * @param  UploadedFile  $file  El archivo cargado
     * @param  string  $subfolder  La subcarpeta destino en public/ (ej. 'images/materials')
     * @param  string|null  $filename  El nombre de archivo opcional
     * @return string Ruta relativa para almacenar en BD
     */
    public function savePublicly(UploadedFile $file, string $subfolder, ?string $filename = null): string
    {
        $subfolder = trim($subfolder, '/');
        $dest = public_path($subfolder);

        if (! File::exists($dest)) {
            File::makeDirectory($dest, 0777, true, true);
        }

        $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');

        if (! $filename) {
            $filename = date('Ymd_His').'_'.Str::random(10).'.'.$extension;
        }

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
     * Resuelve de forma segura y retrocompatible la URL pública de cualquier archivo.
     * Soporta tanto archivos en public/ como registros legacy en storage/app/public/.
     */
    public function url(?string $path): string
    {
        if (blank($path)) {
            return '';
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $cleanPath = ltrim($path, '/');

        // Si ya incluye el prefijo storage/
        if (str_starts_with($cleanPath, 'storage/')) {
            $subPath = substr($cleanPath, 8);
            if (File::exists(public_path($subPath))) {
                return asset($subPath);
            }

            return asset($cleanPath);
        }

        // Si existe directamente en public/
        if (File::exists(public_path($cleanPath))) {
            return asset($cleanPath);
        }

        // Si existe en storage/app/public/
        if (File::exists(storage_path('app/public/'.$cleanPath))) {
            return asset('storage/'.$cleanPath);
        }

        // Si existe en public/storage/
        if (File::exists(public_path('storage/'.$cleanPath))) {
            return asset('storage/'.$cleanPath);
        }

        return asset($cleanPath);
    }

    /**
     * Elimina un archivo físico de forma segura tanto si reside en public/ como en storage/app/public/.
     */
    public function deleteIfExists(?string $path): bool
    {
        if (blank($path)) {
            return false;
        }

        $cleanPath = ltrim($path, '/');

        $deleted = false;

        if (File::exists(public_path($cleanPath)) && ! File::isDirectory(public_path($cleanPath))) {
            $deleted = File::delete(public_path($cleanPath)) || $deleted;
        }

        if (File::exists(storage_path('app/public/'.$cleanPath)) && ! File::isDirectory(storage_path('app/public/'.$cleanPath))) {
            $deleted = File::delete(storage_path('app/public/'.$cleanPath)) || $deleted;
        }

        return $deleted;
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

<?php

function processDirectory($dir)
{
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
    foreach ($files as $file) {
        if ($file->isFile() && in_array($file->getExtension(), ['php'])) {
            $content = file_get_contents($file->getRealPath());
            $original = $content;

            $naturalWords = ['Ups', 'Enviado', 'Copiado', 'CAPTURADO', 'Completado', 'confirmado', 'Finalizada', 'Encolado', 'referido', 'Finalizado', 'Desconectado', 'Procesado', 'listo', 'Cargado', 'Comenzar', 'Generado', 'Notificado', 'Notificaciones', 'Cerrado', 'Success', 'revertir', 'EXITOSA', 'previamente'];

            // Revert ! placement
            $content = preg_replace_callback('/([a-z0-9\-]+:)?([a-z0-9\-]+(?:\[[^\]]+\])?)!/i', function ($m) use ($naturalWords) {
                if (in_array($m[2], $naturalWords)) {
                    return $m[0];
                } // skip natural language

                return ($m[1] ?? '').'!'.$m[2];
            }, $content);

            if ($content !== $original) {
                file_put_contents($file->getRealPath(), $content);
            }
        }
    }
}
processDirectory(__DIR__.'/app');
processDirectory(__DIR__.'/resources');
echo "Done.\n";

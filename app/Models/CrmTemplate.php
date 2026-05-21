<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CrmTemplate extends Model
{
    protected $fillable = ['category', 'message', 'usage_count', 'last_used_at'];

    protected $casts = [
        'last_used_at' => 'datetime',
    ];

    /**
     * Obtiene una plantilla rotativa para una categoría específica.
     * Elige la que menos veces se ha usado o la que hace más tiempo no se usa.
     */
    public static function getRotative(string $category): ?self
    {
        $template = self::where('category', $category)
            ->orderBy('usage_count', 'asc')
            ->orderBy('last_used_at', 'asc')
            ->first();

        if ($template) {
            $template->increment('usage_count');
            $template->update(['last_used_at' => now()]);
        }

        return $template;
    }

    /**
     * Procesa las variables dinámicas del mensaje.
     */
    public function parse(array $data): string
    {
        $parsed = $this->message;
        foreach ($data as $key => $value) {
            $parsed = str_replace('{'.$key.'}', $value, $parsed);
        }

        return $parsed;
    }
}

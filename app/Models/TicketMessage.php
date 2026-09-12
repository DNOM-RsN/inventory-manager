<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class TicketMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'ticket_id',
        'user_id',
        'message',
        'is_internal',
        'attachment_paths',
        'attachment_descriptions',
    ];

    protected $casts = [
        'is_internal' => 'boolean',
        'attachment_paths' => 'array',
        'attachment_descriptions' => 'array',
    ];

    public function ticket()
    {
        return $this->belongsTo(Ticket::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getAttachmentUrl($path): string
    {
        $safePath = is_array($path) ? array_values($path)[0] ?? '' : $path;

        if (! is_string($safePath) || $safePath === '') {
            return '';
        }

        $safePath = ltrim($safePath, '/');

        if (str_starts_with($safePath, 'storage/')) {
            return asset($safePath);
        }

        if (file_exists(public_path($safePath)) && ! is_dir(public_path($safePath))) {
            return asset($safePath);
        }

        return Storage::url($safePath);
    }
}

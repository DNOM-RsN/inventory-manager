<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'type', // nueva_instalacion, migracion, revision
        'description',
        'status', // pending, in_progress, completed, cancelled
        'client_id',
        'created_by',
        'scheduled_at',
        'completed_at',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function technicians()
    {
        return $this->belongsToMany(User::class, 'task_technician');
    }

    public function items()
    {
        return $this->hasMany(TaskItem::class);
    }
}

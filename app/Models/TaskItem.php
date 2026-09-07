<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TaskItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'task_id',
        'itemable_type',
        'itemable_id',
        'assigned_quantity',
        'used_quantity',
        'returned_quantity',
        'evidence_photo_path',
        'notes',
        'status',
    ];

    public function task()
    {
        return $this->belongsTo(Task::class);
    }

    public function itemable()
    {
        return $this->morphTo();
    }
}

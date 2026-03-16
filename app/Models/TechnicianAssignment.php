<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TechnicianAssignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'assigned_by',
        'status',
        'notes',
        'returned_at',
    ];

    protected $casts = [
        'returned_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function assignedByUser()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function items()
    {
        return $this->hasMany(TechnicianAssignmentItem::class);
    }

    public function activeItems()
    {
        return $this->hasMany(TechnicianAssignmentItem::class)->where('status', 'assigned');
    }

    public function gpsItems()
    {
        return $this->hasMany(TechnicianAssignmentItem::class)->where('item_type', 'gps');
    }

    public function simItems()
    {
        return $this->hasMany(TechnicianAssignmentItem::class)->where('item_type', 'sim');
    }

    public function materialItems()
    {
        return $this->hasMany(TechnicianAssignmentItem::class)->where('item_type', 'material');
    }
}

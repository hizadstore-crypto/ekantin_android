<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SantriApprovalHistory extends Model
{
    use HasFactory;

    protected $table = 'santri_approval_history';

    protected $fillable = [
        'santri_id',
        'action_type',
        'status_before',
        'status_after',
        'batas_hutang_before',
        'batas_hutang_after',
        'approved_by',
        'keterangan',
    ];

    protected $casts = [
        'batas_hutang_before' => 'decimal:2',
        'batas_hutang_after' => 'decimal:2',
    ];

    // Relationships
    public function santri()
    {
        return $this->belongsTo(Santri::class);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cuti extends Model
{
    protected $fillable = [
        'user_id',
        'site',
        'pengganti_id',
        'status_pengganti',
        'approved_pengganti_at',
        'tanggal_mulai',
        'tanggal_selesai',
        'jumlah_hari',
        'status',
        'alasan',
    ];

    protected $casts = [
        'tanggal_mulai'         => 'date',
        'tanggal_selesai'       => 'date',
        'approved_pengganti_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pengganti(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengganti_id');
    }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PresensiLembur extends Model
{
    protected $fillable = [
        'user_id',
        'tanggal',
        'tim',
        'alasan',
        'waktu_mulai',
        'waktu_selesai',
        'durasi_menit',
        'link_bukti_foto',
        'status',
        'catatan_admin',
    ];

    protected function casts(): array
    {
        return [
            'tanggal'       => 'date',
            'waktu_mulai'   => 'datetime',
            'waktu_selesai' => 'datetime',
            'durasi_menit'  => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

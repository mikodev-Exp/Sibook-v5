<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MahasiswaProfile extends Model
{
    protected $fillable = [
        'user_id', 'nim', 'universitas', 'program_studi', 'jurusan', 'jurusan_id', 'no_hp', 'angkatan',
        'jenis_kelamin', 'tanggal_lahir', 'link_pasfoto', 'username_ig', 'status_konversi', 'device', 'punya_bpjs',
        'asuransi_kegiatan', 'link_bukti_asuransi',
        'nama_dosen_pembimbing', 'no_hp_dosen_pembimbing',
        'nilai_rangkuman', 'catatan_wawancara',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function rumpunJurusan(): BelongsTo
    {
        return $this->belongsTo(Jurusan::class, 'jurusan_id');
    }

    public function jurusanRelasi(): BelongsTo
    {
        return $this->belongsTo(Jurusan::class, 'jurusan_id');
    }
}
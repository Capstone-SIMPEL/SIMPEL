<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Package extends Model
{
    protected $fillable = [
        'kode', 'nama', 'kategori', 'batas_administrasi', 'tahap', 'published_at',
        'jenis', 'metode', 'deskripsi', 'kebutuhan', 'persyaratan', 'jadwal',
    ];

    protected $casts = [
        'batas_administrasi' => 'datetime',
        'published_at'       => 'datetime',
        'kebutuhan'          => 'array',
        'persyaratan'        => 'array',
        'jadwal'             => 'array',
    ];

    public const TAHAP = [
        'administrasi' => 'Administrasi',
        'pendaftaran'  => 'Pendaftaran',
        'evaluasi'     => 'Evaluasi',
        'selesai'      => 'Selesai',
    ];

    public const STATUS_JUDUL = [
        'administrasi' => 'Administrasi dibuka',
        'pendaftaran'  => 'Pendaftaran dibuka',
        'evaluasi'     => 'Sedang dievaluasi',
        'selesai'      => 'Selesai',
    ];

    public function scopePublished($q)
    {
        return $q->whereNotNull('published_at');
    }

    public function scopeSearch($q, ?string $term)
    {
        return $term
            ? $q->where(fn ($w) => $w->where('nama', 'like', "%{$term}%")->orWhere('kode', 'like', "%{$term}%"))
            : $q;
    }

    public function getTahapLabelAttribute(): string
    {
        return self::TAHAP[$this->tahap] ?? $this->tahap;
    }

    public function getStatusJudulAttribute(): string
    {
        return self::STATUS_JUDUL[$this->tahap] ?? $this->tahap_label;
    }
}

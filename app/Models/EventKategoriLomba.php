<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventKategoriLomba extends Model
{
    protected $table = 'event_kategori_lomba';

    protected $fillable = [
        'id_event',
        'nama_kategori',
        'jarak_km',
        'jam_start',
        'cut_off_menit',
        'kuota',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'jarak_km' => 'float',
            'cut_off_menit' => 'integer',
        ];
    }

    /**
     * Tebak jarak (km) dari nama kategori: "5K" -> 5, "21K"/"Half Marathon" -> 21.1,
     * "42K"/"Full Marathon" -> 42.2. Null kalau nama tidak menyebut jarak (mis. "Fun Run").
     */
    public static function tebakJarak(?string $nama): ?float
    {
        $n = mb_strtolower(trim((string) $nama));
        if ($n === '') {
            return null;
        }
        if (str_contains($n, 'half')) {
            return 21.1;
        }
        if (str_contains($n, 'marathon') && ! str_contains($n, 'ultra')) {
            return 42.2;
        }
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(k|km)\b/', $n, $m)) {
            $km = (float) str_replace(',', '.', $m[1]);

            return match (true) {
                $km == 21.0 => 21.1,
                $km == 42.0 => 42.2,
                default => $km,
            };
        }

        return null;
    }

    /** "21,1 km", atau null kalau jarak belum diisi. */
    public function jarakLabel(): ?string
    {
        if (! $this->jarak_km) {
            return null;
        }

        return rtrim(rtrim(number_format($this->jarak_km, 2, ',', '.'), '0'), ',') . ' km';
    }

    /** "05.30", atau null. */
    public function jamStartLabel(): ?string
    {
        return $this->jam_start ? str_replace(':', '.', $this->jam_start) : null;
    }

    /** "3 jam 30 menit", atau null. */
    public function cutOffLabel(): ?string
    {
        if (! $this->cut_off_menit) {
            return null;
        }
        $jam = intdiv($this->cut_off_menit, 60);
        $menit = $this->cut_off_menit % 60;

        return trim(($jam ? "{$jam} jam " : '') . ($menit ? "{$menit} menit" : ''));
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'id_event');
    }

    public function peserta(): HasMany
    {
        return $this->hasMany(PesertaEvent::class, 'id_kategori_lomba');
    }

    public function getTerdaftarAttribute(): int
    {
        return $this->peserta()->count();
    }

    public function getPersenKuotaAttribute(): float
    {
        if ($this->kuota <= 0) {
            return 0;
        }

        return min(100, round(($this->terdaftar / $this->kuota) * 100, 1));
    }
}

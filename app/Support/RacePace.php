<?php

namespace App\Support;

use App\Models\Event;
use Illuminate\Support\Carbon;

/**
 * "Pace" pendaftaran: rata-rata peserta per minggu dan proyeksinya terhadap target
 * sampai race day. Dihitung dari waktu_daftar (atau created_at kalau kosong).
 */
class RacePace
{
    /** Jendela pengukuran pace (hari). */
    public const JENDELA_HARI = 28;

    /**
     * @return array{
     *   status: 'tercapai'|'aman'|'tertinggal'|'belum-ada-data'|'tidak-berlaku',
     *   per_minggu: float, terdaftar: int, target: int, proyeksi: int,
     *   selisih: int, hari_tersisa: int, tercapai_pada: ?Carbon, hari_sebelum_race: ?int
     * }
     */
    public static function hitung(Event $event, ?Carbon $sekarang = null): array
    {
        $sekarang ??= now();
        $target = (int) $event->target_peserta;
        $raceDay = $event->tanggal_event->copy()->startOfDay();
        $hariTersisa = max(0, (int) $sekarang->copy()->startOfDay()->diffInDays($raceDay, false));

        $waktu = $event->peserta
            ->map(fn ($p) => $p->waktu_daftar ?? $p->created_at)
            ->filter()
            ->filter(fn (Carbon $w) => $w->lte($sekarang));
        $terdaftar = $event->peserta->count();

        $hasil = [
            'status' => 'tidak-berlaku',
            'per_minggu' => 0.0,
            'terdaftar' => $terdaftar,
            'target' => $target,
            'proyeksi' => $terdaftar,
            'selisih' => 0,
            'hari_tersisa' => $hariTersisa,
            'tercapai_pada' => null,
            'hari_sebelum_race' => null,
        ];

        if (! in_array($event->status_event, ['In Progress', 'On Progress'], true) || $target <= 0 || $hariTersisa <= 0) {
            return $hasil;
        }

        if ($terdaftar >= $target) {
            return ['status' => 'tercapai'] + $hasil;
        }

        if ($waktu->isEmpty()) {
            return ['status' => 'belum-ada-data'] + $hasil;
        }

        // Pace dari 28 hari terakhir; kalau pendaftaran baru dibuka, pakai rentang sejak pendaftar pertama
        // (minimal 7 hari supaya satu hari ramai tidak membuat proyeksi melonjak).
        $awalJendela = $sekarang->copy()->subDays(self::JENDELA_HARI);
        $pertama = $waktu->min();
        $mulai = $pertama->gt($awalJendela) ? $pertama : $awalJendela;
        $rentangHari = max(7, round($mulai->diffInDays($sekarang), 2));
        $jumlahDiJendela = $waktu->filter(fn (Carbon $w) => $w->gte($mulai))->count();
        $perHari = $jumlahDiJendela / $rentangHari;

        $proyeksi = (int) floor($terdaftar + $perHari * $hariTersisa);
        $hasil['per_minggu'] = round($perHari * 7, 1);
        $hasil['proyeksi'] = $proyeksi;

        if ($perHari <= 0) {
            return ['status' => 'tertinggal', 'selisih' => $target - $terdaftar] + $hasil;
        }

        if ($proyeksi >= $target) {
            $hariLagi = (int) ceil(($target - $terdaftar) / $perHari);
            $tercapai = $sekarang->copy()->startOfDay()->addDays($hariLagi);

            return [
                'status' => 'aman',
                'tercapai_pada' => $tercapai,
                'hari_sebelum_race' => max(0, (int) $tercapai->diffInDays($raceDay, false)),
            ] + $hasil;
        }

        return ['status' => 'tertinggal', 'selisih' => $target - $proyeksi] + $hasil;
    }
}

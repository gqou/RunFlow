<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // String kosong dianggap "tidak ada nomor", supaya tidak bentrok dengan index unik.
        DB::table('peserta_event')->where('id_pendaftaran', '')->update(['id_pendaftaran' => null]);

        $duplikat = DB::table('peserta_event')
            ->select('id_event', 'id_pendaftaran', DB::raw('COUNT(*) as jumlah'))
            ->whereNotNull('id_pendaftaran')
            ->groupBy('id_event', 'id_pendaftaran')
            ->having('jumlah', '>', 1)
            ->get();

        if ($duplikat->isNotEmpty()) {
            $contoh = $duplikat->take(5)->map(fn ($d) => "event {$d->id_event}: {$d->id_pendaftaran} ({$d->jumlah}x)")->join('; ');
            throw new RuntimeException(
                "Ada nomor pendaftaran ganda di peserta_event, bereskan dulu sebelum migrasi. Contoh: {$contoh}"
            );
        }

        Schema::table('peserta_event', function (Blueprint $table) {
            $table->unique(['id_event', 'id_pendaftaran'], 'peserta_event_nomor_unik');
        });
    }

    public function down(): void
    {
        Schema::table('peserta_event', function (Blueprint $table) {
            $table->dropUnique('peserta_event_nomor_unik');
        });
    }
};

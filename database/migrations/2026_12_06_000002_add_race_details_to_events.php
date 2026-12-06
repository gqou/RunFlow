<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('lokasi')->nullable()->after('tanggal_event');
            $table->string('link_rute', 500)->nullable()->after('lokasi');
            $table->string('lokasi_rpc')->nullable()->after('link_rute');
            $table->date('rpc_mulai')->nullable()->after('lokasi_rpc');
            $table->date('rpc_selesai')->nullable()->after('rpc_mulai');
        });

        Schema::table('event_kategori_lomba', function (Blueprint $table) {
            $table->decimal('jarak_km', 5, 2)->nullable()->after('nama_kategori');
            $table->string('jam_start', 5)->nullable()->after('jarak_km');      // "05:30"
            $table->unsignedSmallInteger('cut_off_menit')->nullable()->after('jam_start');
        });

        // Isi jarak untuk kategori lama yang namanya sudah menyebut jarak (5K, 21K, Half Marathon, ...).
        foreach (DB::table('event_kategori_lomba')->get(['id', 'nama_kategori']) as $kat) {
            $jarak = \App\Models\EventKategoriLomba::tebakJarak($kat->nama_kategori);
            if ($jarak !== null) {
                DB::table('event_kategori_lomba')->where('id', $kat->id)->update(['jarak_km' => $jarak]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('event_kategori_lomba', function (Blueprint $table) {
            $table->dropColumn(['jarak_km', 'jam_start', 'cut_off_menit']);
        });
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn(['lokasi', 'link_rute', 'lokasi_rpc', 'rpc_mulai', 'rpc_selesai']);
        });
    }
};

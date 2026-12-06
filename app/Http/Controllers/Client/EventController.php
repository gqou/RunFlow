<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\AiChat;
use App\Models\Event;
use App\Models\EventKategoriLomba;
use App\Services\NotificationService;
use App\Support\RacePace;
use GuzzleHttp\Client;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EventController extends Controller
{
    public function create(): View
    {
        $jenisEventOptions = config('runflow.jenis_event', []);
        $kategoriPresets = config('runflow.kategori_lomba_presets', []);

        return view('client.events.create', compact('jenisEventOptions', 'kategoriPresets'));
    }

    public function store(Request $request): RedirectResponse
    {
        $jenisEventOptions = config('runflow.jenis_event', []);

        $validated = $request->validate([
            'nama_event' => ['required', 'string', 'max:255'],
            'kategori_event' => ['required', Rule::in($jenisEventOptions)],
            'target_peserta' => ['required', 'integer', 'min:1'],
            'tanggal_event' => ['required', 'date', 'after_or_equal:today'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'link_rute' => ['nullable', 'url:http,https', 'max:500'],
            'lokasi_rpc' => ['nullable', 'string', 'max:255'],
            'rpc_mulai' => ['nullable', 'date', 'after_or_equal:today', 'before_or_equal:tanggal_event'],
            'rpc_selesai' => ['nullable', 'date', 'after_or_equal:rpc_mulai', 'before_or_equal:tanggal_event'],
            'file_tor' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
            'kategori_lomba' => ['required', 'array', 'min:1'],
            'kategori_lomba.*.nama' => ['required', 'string', 'max:100'],
            'kategori_lomba.*.kuota' => ['required', 'integer', 'min:1'],
            'kategori_lomba.*.jarak' => ['nullable', 'numeric', 'min:0.1', 'max:250'],
            'kategori_lomba.*.jam_start' => ['nullable', 'date_format:H:i'],
            'kategori_lomba.*.cut_off' => ['nullable', 'integer', 'min:10', 'max:2880'],
        ], [
            'link_rute.url' => 'Link rute harus berupa alamat web lengkap, diawali https://.',
            'rpc_mulai.before_or_equal' => 'Pengambilan race pack harus sebelum atau pada race day.',
            'rpc_selesai.before_or_equal' => 'Pengambilan race pack harus sebelum atau pada race day.',
            'rpc_selesai.after_or_equal' => 'Tanggal selesai RPC tidak boleh sebelum tanggal mulai.',
            'kategori_lomba.*.jam_start.date_format' => 'Jam start harus berformat jam:menit, misalnya 05:30.',
            'kategori_lomba.*.cut_off.min' => 'Cut-off minimal 10 menit.',
            'tanggal_event.after_or_equal' => 'Tanggal event tidak boleh sudah berlalu.',
            'kategori_lomba.required' => 'Minimal satu kategori lomba harus diisi.',
            'kategori_lomba.*.nama.required' => 'Nama kategori lomba wajib diisi.',
            'kategori_lomba.*.kuota.required' => 'Kuota kategori lomba wajib diisi.',
        ]);

        $filePath = null;
        if ($request->hasFile('file_tor')) {
            $filePath = $request->file('file_tor')->store('tor');
        }

        $event = $request->user()->events()->create([
            'nama_event' => $validated['nama_event'],
            'kategori_event' => $validated['kategori_event'],
            'target_peserta' => $validated['target_peserta'],
            'tanggal_event' => $validated['tanggal_event'],
            'lokasi' => $validated['lokasi'] ?? null,
            'link_rute' => $validated['link_rute'] ?? null,
            'lokasi_rpc' => $validated['lokasi_rpc'] ?? null,
            'rpc_mulai' => $validated['rpc_mulai'] ?? null,
            'rpc_selesai' => $validated['rpc_selesai'] ?? ($validated['rpc_mulai'] ?? null),
            'file_tor' => $filePath,
            'status_event' => 'Pending',
        ]);

        foreach ($validated['kategori_lomba'] as $index => $kat) {
            EventKategoriLomba::create([
                'id_event' => $event->id,
                'nama_kategori' => trim($kat['nama']),
                'jarak_km' => filled($kat['jarak'] ?? null) ? (float) $kat['jarak'] : EventKategoriLomba::tebakJarak($kat['nama']),
                'jam_start' => $kat['jam_start'] ?? null ?: null,
                'cut_off_menit' => filled($kat['cut_off'] ?? null) ? (int) $kat['cut_off'] : null,
                'kuota' => (int) $kat['kuota'],
                'urutan' => $index,
            ]);
        }

        NotificationService::notifyEOStaff(
            'event_submitted',
            $event,
            "Pengajuan event baru: {$event->nama_event} dari {$request->user()->name}."
        );

        return redirect()->route('client.dashboard')
            ->with('success', 'Event berhasil dibuat. EO telah menerima notifikasi pengajuan Anda.');
    }

    public function show(Event $event): View
    {
        $this->authorize('view', $event);

        $event->load(['progress', 'messages.pengirim', 'peserta.kategoriLomba', 'kategoriLomba', 'aiChats.user', 'review']);

        $firstUnreadId = $event->messages
            ->where('id_pengirim', '!=', auth()->id())
            ->whereNull('read_at')
            ->whereNull('deleted_at')
            ->sortBy('id')
            ->first()?->id;

        if ($firstUnreadId) {
            $event->messages()
                ->where('id_pengirim', '!=', auth()->id())
                ->whereNull('read_at')
                ->update(['read_at' => now()]);
        }

        $kategoriStats = $event->kategoriLomba->map(function ($kat) use ($event) {
            $terdaftar = $event->peserta->where('id_kategori_lomba', $kat->id)->count();

            return [
                'id' => $kat->id,
                'nama' => $kat->nama_kategori,
                'kuota' => $kat->kuota,
                'terdaftar' => $terdaftar,
                'persen' => $kat->kuota > 0 ? min(100, round(($terdaftar / $kat->kuota) * 100, 1)) : 0,
                'sisa' => max(0, $kat->kuota - $terdaftar),
            ];
        });

        $stats = [
            'jumlah_peserta' => $event->peserta->count(),
            'gender' => $event->peserta->groupBy('gender')->map->count(),
        ];

        $usiaGroups = [
            'under 20' => $event->peserta->filter(fn ($p) => $p->usia !== null && $p->usia < 20)->count(),
            '20-29' => $event->peserta->filter(fn ($p) => $p->usia >= 20 && $p->usia <= 29)->count(),
            '30-39' => $event->peserta->filter(fn ($p) => $p->usia >= 30 && $p->usia <= 39)->count(),
            '40-49' => $event->peserta->filter(fn ($p) => $p->usia >= 40 && $p->usia <= 49)->count(),
            '50+' => $event->peserta->filter(fn ($p) => $p->usia >= 50)->count(),
        ];

        $revenueStats = $event->kategoriLomba->map(function ($kat) use ($event) {
            $pesertaKat = $event->peserta->where('id_kategori_lomba', $kat->id);
            $terdaftar = $pesertaKat->count();
            $revenue = $pesertaKat->sum('nominal_pembayaran');

            return [
                'id' => $kat->id,
                'nama' => $kat->nama_kategori,
                'terdaftar' => $terdaftar,
                'revenue' => $revenue,
                'rata_harga' => $terdaftar > 0 ? (int) round($pesertaKat->avg('nominal_pembayaran')) : 0,
            ];
        });

        $totalRevenue = $event->peserta->sum('nominal_pembayaran');
        $rataRataBayar = $stats['jumlah_peserta'] > 0
            ? (int) round($event->peserta->avg('nominal_pembayaran'))
            : 0;

        $analyticsReady = in_array($event->status_event, ['In Progress', 'Completed'], true)
            && $stats['jumlah_peserta'] > 0;

        $isIncompleteData = $event->status_event === 'In Progress'
            && ($stats['jumlah_peserta'] === 0 || $event->progress->isEmpty());

        $pace = RacePace::hitung($event);

        return view('client.events.show', compact(
            'event',
            'pace',
            'stats',
            'usiaGroups',
            'kategoriStats',
            'firstUnreadId',
            'revenueStats',
            'totalRevenue',
            'rataRataBayar',
            'analyticsReady',
            'isIncompleteData',
        ));
    }

    public function chat(Request $request, Event $event)
    {
        $this->authorize('view', $event);

        $request->validate([
            'pertanyaan' => ['required', 'string', 'max:1000'],
        ]);

        $batas = (int) config('services.llm.daily_limit', 0);
        $terpakai = $this->aiQuestionsToday($request->user()->id);
        if ($batas > 0 && $terpakai >= $batas) {
            $pesan = "Batas {$batas} pertanyaan ke Asisten AI hari ini sudah habis. Kuota terisi lagi besok pukul 00.00.";
            if ($request->expectsJson()) {
                return response()->json(['message' => $pesan, 'sisa' => 0], 429);
            }

            return back()->with('error', $pesan);
        }

        $event->load(['peserta', 'progress', 'kategoriLomba']);

        $pertanyaan = trim($request->pertanyaan);

        if ($this->isAmbiguousQuestion($pertanyaan)) {
            $jawaban = 'Pertanyaan Anda terlalu umum atau ambigu. Coba lebih spesifik, misalnya: "Kategori lomba mana yang paling diminati?", "Bagaimana distribusi gender peserta?", atau "Berapa persen target peserta yang sudah tercapai?"';
        } else {
            $context = $this->buildContext($event);
            $jawaban = $this->callLLM($pertanyaan, $context);
        }

        AiChat::create([
            'id_event' => $event->id,
            'id_user' => $request->user()->id,
            'pertanyaan' => $pertanyaan,
            'jawaban' => $jawaban,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'sisa' => $batas > 0 ? max(0, $batas - $terpakai - 1) : null,
                'pertanyaan' => $pertanyaan,
                'jawaban' => $jawaban,
                'time' => now()->format('H:i'),
                'user_initial' => strtoupper(substr($request->user()->name, 0, 1)),
            ]);
        }

        return back()->with('success', 'Jawaban AI berhasil disimpan.');
    }

    private function aiQuestionsToday(int $userId): int
    {
        return AiChat::where('id_user', $userId)
            ->where('created_at', '>=', now()->startOfDay())
            ->count();
    }

    private function isAmbiguousQuestion(string $pertanyaan): bool
    {
        $normalized = mb_strtolower(trim($pertanyaan));
        $normalized = rtrim($normalized, '?!.');

        if ($normalized === '') {
            return true;
        }

        $ambiguous = [
            'bagaimana', 'gimana', 'info', 'data', 'apa', 'kenapa',
            'tolong', 'bantu', 'analisis', 'analisa', 'lihat', 'cek',
        ];

        return in_array($normalized, $ambiguous, true);
    }

    private function buildContext(Event $event): string
    {
        $peserta = $event->peserta;
        $jumlah = $peserta->count();
        $laki = $peserta->where('gender', 'L')->count();
        $perempuan = $peserta->where('gender', 'P')->count();
        $progress = $event->progress->map(fn ($p) => "{$p->nama_tahapan} ({$p->status_tahapan})")->join(', ');

        $usiaGroups = [
            'under 20' => $peserta->filter(fn ($p) => $p->usia !== null && $p->usia < 20)->count(),
            '20-29' => $peserta->filter(fn ($p) => $p->usia >= 20 && $p->usia <= 29)->count(),
            '30-39' => $peserta->filter(fn ($p) => $p->usia >= 30 && $p->usia <= 39)->count(),
            '40-49' => $peserta->filter(fn ($p) => $p->usia >= 40 && $p->usia <= 49)->count(),
            '50+' => $peserta->filter(fn ($p) => $p->usia >= 50)->count(),
        ];
        $usiaStr = collect($usiaGroups)->map(fn ($c, $k) => "{$k}: {$c}")->join(', ');

        $kategoriLombaStr = $event->kategoriLomba->map(function ($kat) use ($peserta) {
            $terdaftar = $peserta->where('id_kategori_lomba', $kat->id)->count();
            $persentase = $kat->kuota > 0
                ? round(($terdaftar / $kat->kuota) * 100, 1)
                : 0;

            return "{$kat->nama_kategori}: {$terdaftar} pendaftar dari kuota {$kat->kuota} ({$persentase}% terisi)";
        })->join(', ');

        $totalRevenue = $peserta->sum('nominal_pembayaran');
        $revenuePerKategori = $event->kategoriLomba->map(function ($kat) use ($peserta) {
            $revenue = $peserta->where('id_kategori_lomba', $kat->id)->sum('nominal_pembayaran');

            return "{$kat->nama_kategori}: Rp ".number_format($revenue, 0, ',', '.');
        })->join(', ');

        // Tanggal hari ini dan kapan data terakhir diperbarui, supaya AI tidak
        // menyajikan angka lama seolah-olah kondisi terkini.
        $terakhirDiperbarui = $peserta->max('updated_at');
        $kesegaran = $terakhirDiperbarui
            ? 'Data peserta terakhir diperbarui: '.$terakhirDiperbarui->locale('id')->translatedFormat('d F Y H.i')
                .' ('.$terakhirDiperbarui->locale('id')->diffForHumans().')'
            : 'Data peserta: belum ada yang diunggah EO';

        $context = 'Tanggal hari ini: '.now()->locale('id')->translatedFormat('d F Y')."\n"
            ."{$kesegaran}\n"
            ."Event: {$event->nama_event}\n"
            ."Jenis Event: {$event->kategori_event}\n"
            ."Tanggal: {$event->tanggal_event->format('d M Y')}\n"
            .'Lokasi start/finish: '.($event->lokasi ?: 'belum diisi')."\n"
            .'Race pack: '.($event->jadwalRpcLabel() ? $event->jadwalRpcLabel().' di '.($event->lokasi_rpc ?: 'lokasi belum diisi') : 'belum dijadwalkan')."\n"
            .'Jarak & jam start per kategori: '.$event->kategoriLomba->map(fn ($k) => $k->nama_kategori.' ('.($k->jarakLabel() ?? 'jarak belum diisi').', start '.($k->jamStartLabel() ?? 'belum diisi').($k->cutOffLabel() ? ', cut-off '.$k->cutOffLabel() : '').')')->join('; ')."\n"
            ."Target Peserta: {$event->target_peserta}\n"
            ."Jumlah Peserta Terdaftar: $jumlah\n"
            ."Gender - Laki-laki: $laki, Perempuan: $perempuan\n"
            ."Sebaran Usia: $usiaStr\n"
            ."Kategori Lomba: $kategoriLombaStr\n"
            .'Total Revenue: Rp '.number_format($totalRevenue, 0, ',', '.')."\n"
            ."Revenue per Kategori: $revenuePerKategori\n"
            ."Progress Tahapan: $progress\n"
            ."Status Event: {$event->status_event}";

        if ($jumlah > 500) {
            $context .= "\n\nCatatan: Data dibatasi ke ringkasan agregat karena volume peserta besar ({$jumlah} orang). Analisis berdasarkan statistik di atas.";
        }

        return $context;
    }

    private function callLLM(string $pertanyaan, string $context): string
    {
        $apiKey = config('services.llm.api_key');
        $provider = config('services.llm.provider', 'gemini');
        $apiUrl = config('services.llm.api_url');

        if (empty($apiKey)) {
            return 'Fitur AI tidak tersedia saat ini. Silakan konfigurasi LLM_API_KEY.';
        }

        $prompt = "Kamu adalah asisten analitik event lari. Jawab langsung, ringkas, dan berdasarkan data yang diberikan.\n"
            ."Kalau data peserta sudah lebih dari 7 hari tidak diperbarui, sebutkan tanggal pembaruannya agar pengguna tahu angkanya mungkin sudah berubah.\n"
            ."Gunakan definisi berikut secara konsisten:\n"
            ."- \"paling diminati\" atau \"terpopuler\" berarti jumlah pendaftar terbanyak.\n"
            ."- \"keterisian kuota tertinggi\" berarti persentase pendaftar terhadap kuota terbesar.\n"
            ."- \"kuota terbesar\" berarti kapasitas slot terbesar yang disediakan.\n"
            ."Jika pertanyaan memiliki beberapa penafsiran yang masuk akal, pilih penafsiran yang paling sesuai, berikan jawaban utama terlebih dahulu, lalu sebutkan alternatifnya secara singkat bila relevan.\n"
            ."Hanya minta klarifikasi jika pertanyaan benar-benar tidak memiliki topik atau metrik yang dapat dianalisis, seperti \"gimana\", \"info\", atau \"analisis\".\n"
            ."Jangan meminta klarifikasi jika jawaban masih dapat diberikan dari data yang tersedia.\n\n"
            ."Data event:\n{$context}\n\nPertanyaan: {$pertanyaan}";

        try {
            $client = new Client(['timeout' => 30]);

            if ($provider === 'gemini') {
                $response = $client->post($apiUrl.'?key='.$apiKey, [
                    'json' => [
                        'contents' => [
                            ['parts' => [['text' => $prompt]]],
                        ],
                    ],
                    'headers' => ['Content-Type' => 'application/json'],
                ]);

                $data = json_decode($response->getBody()->getContents(), true);

                return $data['candidates'][0]['content']['parts'][0]['text'] ?? 'Tidak ada jawaban dari AI.';
            }

            $response = $client->post($apiUrl, [
                'json' => [
                    'model' => 'gpt-3.5-turbo',
                    'messages' => [['role' => 'user', 'content' => $prompt]],
                ],
                'headers' => [
                    'Authorization' => 'Bearer '.$apiKey,
                    'Content-Type' => 'application/json',
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            return $data['choices'][0]['message']['content'] ?? 'Tidak ada jawaban dari AI.';
        } catch (\Exception $e) {
            return 'Gagal menghubungi layanan AI: '.$e->getMessage();
        }
    }
}

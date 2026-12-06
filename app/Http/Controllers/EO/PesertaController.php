<?php

namespace App\Http\Controllers\EO;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\PesertaEvent;
use App\Services\KategoriLombaNormalizer;
use App\Services\PesertaFileReader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PesertaController extends Controller
{
    public function index(Request $request): View
    {
        $events = Event::with(['kategoriLomba', 'peserta'])
            ->orderBy('nama_event')
            ->get();

        return view('eo.peserta.index', compact('events'));
    }

    public function showUpload(Event $event): View
    {
        $event->load('kategoriLomba');

        return view('eo.peserta.upload', compact('event'));
    }

    public function downloadTemplate(Event $event): StreamedResponse
    {
        $event->load('kategoriLomba');
        $sampleKategori = $event->kategoriLomba->first()?->nama_kategori ?? '5K';
        $filename = 'template-peserta-' . str($event->nama_event)->slug() . '.csv';

        return response()->streamDownload(function () use ($sampleKategori) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'id_pendaftaran',
                'nama_peserta',
                'gender',
                'usia',
                'kategori',
                'ukuran_jersey',
                'waktu_daftar',
                'nominal_pembayaran',
            ]);
            fputcsv($out, [
                'REG-001',
                'Contoh Nama',
                'L',
                '25',
                $sampleKategori,
                'M',
                now()->format('Y-m-d H:i:s'),
                '150000',
            ]);
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function uploadCsv(Request $request, Event $event): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:5120'],
            'mode'     => ['nullable', 'in:tambah,ganti'],
        ], [
            'csv_file.mimes' => 'Format file harus CSV atau Excel (.xlsx).',
        ]);

        $event->load('kategoriLomba');

        if ($event->kategoriLomba->isEmpty()) {
            return back()->with('error', 'Event ini belum memiliki kategori lomba. Client harus mendefinisikan kategori lomba terlebih dahulu.');
        }

        $file = $request->file('csv_file');
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension());

        try {
            [$header, $rows] = PesertaFileReader::read($file->getRealPath(), $extension);
        } catch (RuntimeException $e) {
            return back()
                ->with('error', $e->getMessage())
                ->with('import_errors', [$e->getMessage()]);
        }

        $requiredHeaders = ['nama_peserta', 'kategori'];
        $missing = array_diff($requiredHeaders, $header);
        if ($missing !== []) {
            return back()
                ->with('error', 'Header file tidak sesuai. Unduh template standar lalu isi ulang.')
                ->with('import_errors', ['Kolom wajib hilang: ' . implode(', ', $missing)]);
        }

        $imported = 0;
        $errors = [];
        $preview = [];
        $rowNumber = 1;
        $mode = $request->input('mode', 'tambah');
        $dihapus = 0;

        // Satu transaksi untuk seluruh impor: kalau ada error tak terduga di tengah jalan,
        // tidak ada data setengah jadi yang tertinggal. Mode "ganti" juga dibatalkan
        // kalau file barunya tidak menghasilkan satu peserta pun.
        DB::beginTransaction();

        try {
            if ($mode === 'ganti') {
                $dihapus = $event->peserta()->delete();
            }

            $nomorTersimpan = $event->peserta()->whereNotNull('id_pendaftaran')->pluck('id_pendaftaran')->flip()->all();
            $nomorDiFile = [];

            foreach ($rows as $row) {
                $rowNumber++;

                if (count($row) < count($header)) {
                    $row = array_pad($row, count($header), '');
                }

                if (count($row) !== count($header)) {
                    $errors[] = "Baris {$rowNumber}: jumlah kolom tidak sesuai header.";
                    continue;
                }

                $data = array_combine($header, $row);

                if (! isset($data['nama_peserta']) || trim($data['nama_peserta']) === '') {
                    $errors[] = "Baris {$rowNumber}: nama_peserta kosong, dilewati.";
                    continue;
                }

                $rawKategori = trim($data['kategori'] ?? '');
                if ($rawKategori === '') {
                    $errors[] = "Baris {$rowNumber}: kategori lomba wajib diisi.";
                    continue;
                }

                $resolved = KategoriLombaNormalizer::resolve($rawKategori, $event->kategoriLomba);
                if ($resolved === null) {
                    $allowed = $event->kategoriLomba->pluck('nama_kategori')->join(', ');
                    $errors[] = "Baris {$rowNumber}: kategori \"{$rawKategori}\" tidak valid. Gunakan: {$allowed}.";
                    continue;
                }

                $terdaftar = $event->peserta()->where('id_kategori_lomba', $resolved->id)->count();
                if ($terdaftar >= $resolved->kuota) {
                    $errors[] = "Baris {$rowNumber}: kuota kategori {$resolved->nama_kategori} sudah penuh ({$resolved->kuota}).";
                    continue;
                }

                $gender = strtoupper(trim($data['gender'] ?? ''));
                if (! in_array($gender, ['L', 'P'], true)) {
                    $errors[] = "Baris {$rowNumber}: gender harus L atau P.";
                    continue;
                }

                $usiaRaw = trim($data['usia'] ?? '');
                if ($usiaRaw === '' || ! is_numeric($usiaRaw)) {
                    $errors[] = "Baris {$rowNumber}: usia wajib berupa angka.";
                    continue;
                }

                $nominalRaw = trim($data['nominal_pembayaran'] ?? '');
                if ($nominalRaw !== '' && ! is_numeric($nominalRaw)) {
                    $errors[] = "Baris {$rowNumber}: nominal_pembayaran harus berupa angka.";
                    continue;
                }

                $nominal = $nominalRaw !== '' ? (int) $nominalRaw : 0;
                if ($nominal < 0) {
                    $errors[] = "Baris {$rowNumber}: nominal_pembayaran tidak boleh negatif.";
                    continue;
                }

                $waktuRaw = trim($data['waktu_daftar'] ?? '');
                if ($waktuRaw !== '' && strtotime($waktuRaw) === false) {
                    $errors[] = "Baris {$rowNumber}: waktu_daftar bukan tanggal yang valid (contoh: 2026-01-31 08:00).";
                    continue;
                }

                $nomor = trim($data['id_pendaftaran'] ?? '');
                $nomor = $nomor === '' ? null : $nomor;
                if ($nomor !== null) {
                    if (isset($nomorDiFile[$nomor])) {
                        $errors[] = "Baris {$rowNumber}: nomor pendaftaran {$nomor} muncul lebih dari sekali di file ini (pertama di baris {$nomorDiFile[$nomor]}).";
                        continue;
                    }
                    if (isset($nomorTersimpan[$nomor])) {
                        $errors[] = "Baris {$rowNumber}: peserta dengan nomor pendaftaran {$nomor} sudah ada, dilewati.";
                        continue;
                    }
                    $nomorDiFile[$nomor] = $rowNumber;
                }

                PesertaEvent::create([
                    'id_event'           => $event->id,
                    'id_kategori_lomba'  => $resolved->id,
                    'id_pendaftaran'     => $nomor,
                    'nama_peserta'       => trim($data['nama_peserta']),
                    'gender'             => $gender,
                    'usia'               => (int) $usiaRaw,
                    'kategori'           => $resolved->nama_kategori,
                    'ukuran_jersey'      => trim($data['ukuran_jersey'] ?? ''),
                    'waktu_daftar'       => $waktuRaw !== '' ? $waktuRaw : now(),
                    'nominal_pembayaran' => $nominal,
                ]);

                $preview[$resolved->nama_kategori] = ($preview[$resolved->nama_kategori] ?? 0) + 1;
                $imported++;
            }

            if ($imported === 0) {
                DB::rollBack();
            } else {
                DB::commit();
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        if ($imported === 0) {
            $shown = array_slice($errors, 0, 10);
            if (count($errors) > 10) {
                $shown[] = '...dan ' . (count($errors) - 10) . ' error lainnya.';
            }

            return back()
                ->with('error', 'Impor gagal, tidak ada peserta yang disimpan' . ($mode === 'ganti' ? ' dan data lama tidak diubah' : '') . '. Periksa daftar kesalahan di bawah.')
                ->with('import_errors', $shown ?: ['File tidak berisi baris peserta.']);
        }

        $message = "{$imported} peserta berhasil diimpor.";
        if ($mode === 'ganti') {
            $message = "Data lama ({$dihapus} peserta) diganti. " . $message;
        }
        if (! empty($preview)) {
            $breakdown = collect($preview)->map(fn ($c, $k) => "{$k}: {$c}")->join(', ');
            $message .= " ({$breakdown})";
        }
        if (! empty($errors)) {
            $message .= ' ' . count($errors) . ' baris dilewati.';
        }

        $shown = array_slice($errors, 0, 10);
        if (count($errors) > 10) {
            $shown[] = '...dan ' . (count($errors) - 10) . ' error lainnya.';
        }

        return redirect()->route('eo.events.show', $event)
            ->with('success', $message)
            ->with('import_errors', $shown);
    }

    public function showPeserta(Event $event, Request $request): View
    {
        $event->load('kategoriLomba');

        $query = $event->peserta()->with('kategoriLomba');

        if ($request->filled('kategori')) {
            $query->where('id_kategori_lomba', $request->kategori);
        }

        if ($request->filled('q')) {
            $cari = trim((string) $request->q);
            $query->where(function ($q) use ($cari) {
                $q->where('nama_peserta', 'like', "%{$cari}%")
                    ->orWhere('id_pendaftaran', 'like', "%{$cari}%");
            });
        }

        $peserta = $query->orderBy('nama_peserta')->paginate(20)->withQueryString();

        return view('eo.peserta.list', compact('event', 'peserta'));
    }

    /**
     * Ekspor memakai kolom yang sama dengan template, jadi file hasil ekspor
     * bisa diedit di Excel lalu diunggah ulang dengan mode "ganti".
     */
    public function export(Event $event, Request $request): StreamedResponse
    {
        $query = $event->peserta()->orderBy('nama_peserta');
        if ($request->filled('kategori')) {
            $query->where('id_kategori_lomba', $request->kategori);
        }

        $filename = 'peserta-' . str($event->nama_event)->slug() . '-' . now()->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8 dengan benar
            fputcsv($out, ['id_pendaftaran', 'nama_peserta', 'gender', 'usia', 'kategori', 'ukuran_jersey', 'waktu_daftar', 'nominal_pembayaran']);
            $query->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $p) {
                    fputcsv($out, [
                        $p->id_pendaftaran,
                        $p->nama_peserta,
                        $p->gender,
                        $p->usia,
                        $p->kategori,
                        $p->ukuran_jersey,
                        $p->waktu_daftar?->format('Y-m-d H:i:s'),
                        $p->nominal_pembayaran,
                    ]);
                }
            });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function create(Event $event): View|RedirectResponse
    {
        $event->load('kategoriLomba');
        if ($event->kategoriLomba->isEmpty()) {
            return redirect()->route('eo.events.peserta', $event)
                ->with('error', 'Event ini belum punya kategori lomba, jadi peserta belum bisa ditambahkan.');
        }

        return view('eo.peserta.form', ['event' => $event, 'peserta' => new PesertaEvent()]);
    }

    public function store(Request $request, Event $event): RedirectResponse
    {
        $event->load('kategoriLomba');
        $data = $this->validatePeserta($request, $event);

        PesertaEvent::create($data + ['id_event' => $event->id, 'waktu_daftar' => now()]);

        return redirect()->route('eo.events.peserta', $event)
            ->with('success', "Peserta {$data['nama_peserta']} ditambahkan.");
    }

    public function edit(PesertaEvent $peserta): View
    {
        $event = $peserta->event()->with('kategoriLomba')->firstOrFail();

        return view('eo.peserta.form', compact('event', 'peserta'));
    }

    public function update(Request $request, PesertaEvent $peserta): RedirectResponse
    {
        $event = $peserta->event()->with('kategoriLomba')->firstOrFail();
        $data = $this->validatePeserta($request, $event, $peserta);

        $peserta->update($data);

        return redirect()->route('eo.events.peserta', $event)
            ->with('success', "Data {$peserta->nama_peserta} disimpan.");
    }

    public function destroy(PesertaEvent $peserta): RedirectResponse
    {
        $event = $peserta->event;
        $nama = $peserta->nama_peserta;
        $peserta->delete();

        return redirect()->route('eo.events.peserta', $event)
            ->with('success', "Peserta {$nama} dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePeserta(Request $request, Event $event, ?PesertaEvent $peserta = null): array
    {
        $data = $request->validate([
            'id_pendaftaran'     => [
                'nullable', 'string', 'max:50',
                Rule::unique('peserta_event', 'id_pendaftaran')
                    ->where('id_event', $event->id)
                    ->ignore($peserta?->id),
            ],
            'nama_peserta'       => ['required', 'string', 'max:255'],
            'gender'             => ['required', 'in:L,P'],
            'usia'               => ['required', 'integer', 'min:1', 'max:120'],
            'id_kategori_lomba'  => ['required', Rule::in($event->kategoriLomba->pluck('id')->all())],
            'ukuran_jersey'      => ['nullable', 'string', 'max:10'],
            'nominal_pembayaran' => ['nullable', 'integer', 'min:0'],
        ], [
            'id_pendaftaran.unique' => 'Nomor pendaftaran ini sudah dipakai peserta lain di event ini.',
            'id_kategori_lomba.in'  => 'Pilih salah satu kategori lomba event ini.',
        ], [
            'id_pendaftaran' => 'nomor pendaftaran', 'nama_peserta' => 'nama', 'id_kategori_lomba' => 'kategori lomba',
            'ukuran_jersey' => 'ukuran jersey', 'nominal_pembayaran' => 'nominal pembayaran',
        ]);

        $kategori = $event->kategoriLomba->firstWhere('id', (int) $data['id_kategori_lomba']);
        $pindahKategori = ! $peserta || (int) $peserta->id_kategori_lomba !== $kategori->id;
        if ($pindahKategori) {
            $terisi = $event->peserta()->where('id_kategori_lomba', $kategori->id)->count();
            if ($terisi >= $kategori->kuota) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'id_kategori_lomba' => "Kuota kategori {$kategori->nama_kategori} sudah penuh ({$kategori->kuota}).",
                ]);
            }
        }

        $data['id_pendaftaran'] = filled($data['id_pendaftaran'] ?? null) ? trim($data['id_pendaftaran']) : null;
        $data['kategori'] = $kategori->nama_kategori;
        $data['ukuran_jersey'] = $data['ukuran_jersey'] ?? null;
        $data['nominal_pembayaran'] = (int) ($data['nominal_pembayaran'] ?? 0);

        return $data;
    }
}

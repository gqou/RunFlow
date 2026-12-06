<?php

namespace App\Http\Controllers\EO;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventProgress;
use App\Services\NotificationService;
use App\Support\RacePace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EventController extends Controller
{
    private const TAHAPAN_STATUSES = ['Pending', 'In Progress', 'Done'];

    /** Map UI value to DB enum (legacy column uses "On Progress"). */
    private function normalizeTahapanStatus(string $status): string
    {
        return in_array($status, ['In Progress', 'On Progress'], true) ? 'On Progress' : $status;
    }

    public function show(Event $event): View
    {
        $event->load(['client', 'progress', 'messages.pengirim', 'peserta.kategoriLomba', 'kategoriLomba', 'review.client']);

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

        $pace = RacePace::hitung($event);

        return view('eo.events.show', compact('event', 'stats', 'kategoriStats', 'firstUnreadId', 'pace'));
    }

    /** EO melengkapi detail lomba: lokasi, rute, race pack, serta jarak/jam start/cut-off tiap kategori. */
    public function updateRaceDetail(Request $request, Event $event): RedirectResponse
    {
        $validated = $request->validate([
            'lokasi' => ['nullable', 'string', 'max:255'],
            'link_rute' => ['nullable', 'url:http,https', 'max:500'],
            'lokasi_rpc' => ['nullable', 'string', 'max:255'],
            'rpc_mulai' => ['nullable', 'date', 'before_or_equal:' . $event->tanggal_event->toDateString()],
            'rpc_selesai' => ['nullable', 'date', 'after_or_equal:rpc_mulai', 'before_or_equal:' . $event->tanggal_event->toDateString()],
            'kategori' => ['array'],
            'kategori.*.jarak' => ['nullable', 'numeric', 'min:0.1', 'max:250'],
            'kategori.*.jam_start' => ['nullable', 'date_format:H:i'],
            'kategori.*.cut_off' => ['nullable', 'integer', 'min:10', 'max:2880'],
        ], [
            'link_rute.url' => 'Link rute harus berupa alamat web lengkap, diawali https://.',
            'rpc_mulai.before_or_equal' => 'Pengambilan race pack harus sebelum atau pada race day.',
            'rpc_selesai.before_or_equal' => 'Pengambilan race pack harus sebelum atau pada race day.',
            'rpc_selesai.after_or_equal' => 'Tanggal selesai RPC tidak boleh sebelum tanggal mulai.',
            'kategori.*.jam_start.date_format' => 'Jam start harus berformat jam:menit, misalnya 05:30.',
            'kategori.*.cut_off.min' => 'Cut-off minimal 10 menit.',
        ]);

        $event->update([
            'lokasi' => $validated['lokasi'] ?? null,
            'link_rute' => $validated['link_rute'] ?? null,
            'lokasi_rpc' => $validated['lokasi_rpc'] ?? null,
            'rpc_mulai' => $validated['rpc_mulai'] ?? null,
            'rpc_selesai' => $validated['rpc_selesai'] ?? ($validated['rpc_mulai'] ?? null),
        ]);

        foreach ($validated['kategori'] ?? [] as $id => $data) {
            $event->kategoriLomba()->whereKey($id)->update([
                'jarak_km' => filled($data['jarak'] ?? null) ? (float) $data['jarak'] : null,
                'jam_start' => ($data['jam_start'] ?? null) ?: null,
                'cut_off_menit' => filled($data['cut_off'] ?? null) ? (int) $data['cut_off'] : null,
            ]);
        }

        return back()->with('success', 'Info lomba diperbarui.');
    }

    public function approve(Request $request, Event $event): RedirectResponse
    {
        if (! $event->isPending()) {
            return back()->with('error', 'Hanya event berstatus Pending yang dapat disetujui.');
        }

        if (! $event->canTransitionTo('In Progress')) {
            return back()->with('error', 'Transisi status tidak diizinkan.');
        }

        $event->update([
            'status_event' => 'In Progress',
            'alasan_penolakan' => null,
            'ditinjau_pada' => now(),
            'ditinjau_oleh' => $request->user()->id,
        ]);

        NotificationService::notifyClient(
            'event_approved',
            $event,
            "Pengajuan \"{$event->nama_event}\" telah disetujui dan status diubah menjadi In Progress."
        );

        return back()->with('success', 'Event berhasil disetujui dan status diubah menjadi In Progress.');
    }

    public function reject(Request $request, Event $event): RedirectResponse
    {
        if (! $event->isPending()) {
            return back()->with('error', 'Hanya event berstatus Pending yang dapat ditolak.');
        }

        if (! $event->canTransitionTo('Rejected')) {
            return back()->with('error', 'Transisi status tidak diizinkan.');
        }

        $validated = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan wajib diisi.',
            'alasan_penolakan.min' => 'Alasan penolakan minimal 10 karakter.',
        ]);

        $event->update([
            'status_event' => 'Rejected',
            'alasan_penolakan' => $validated['alasan_penolakan'],
            'ditinjau_pada' => now(),
            'ditinjau_oleh' => $request->user()->id,
        ]);

        NotificationService::notifyClient(
            'event_rejected',
            $event,
            "Pengajuan \"{$event->nama_event}\" ditolak. Alasan: {$validated['alasan_penolakan']}"
        );

        return back()->with('success', 'Event ditolak. Alasan penolakan telah dikirim ke Client.');
    }

    public function unreject(Request $request, Event $event): RedirectResponse
    {
        if (! $event->isRejected()) {
            return back()->with('error', 'Hanya event berstatus Rejected yang dapat dibatalkan penolakannya.');
        }

        if (! $event->canTransitionTo('In Progress')) {
            return back()->with('error', 'Transisi status tidak diizinkan.');
        }

        $event->update([
            'status_event' => 'In Progress',
            'alasan_penolakan' => null,
            'ditinjau_pada' => now(),
            'ditinjau_oleh' => $request->user()->id,
        ]);

        NotificationService::notifyClient(
            'event_unrejected',
            $event,
            "Penolakan \"{$event->nama_event}\" dibatalkan. Event kini berstatus In Progress."
        );

        return back()->with('success', 'Penolakan dibatalkan. Event kembali ke status In Progress.');
    }

    public function updateStatus(Request $request, Event $event): RedirectResponse
    {
        $request->validate([
            'status_event' => ['required', Rule::in(Event::STATUSES)],
        ]);

        $next = $request->status_event;

        if ($next === $event->status_event) {
            return back()->with('success', 'Status event tidak berubah.');
        }

        if (! $event->canTransitionTo($next)) {
            return back()->with(
                'error',
                "Tidak dapat mengubah status dari {$event->status_event} ke {$next}."
            );
        }

        // Rejected → In Progress must use the explicit unreject action.
        if ($event->isRejected() && $next === 'In Progress') {
            return back()->with(
                'error',
                'Gunakan tombol Batalkan Penolakan untuk mengaktifkan kembali event yang ditolak.'
            );
        }

        // Pending approvals/rejections use dedicated endpoints.
        if ($event->isPending()) {
            return back()->with(
                'error',
                'Gunakan tombol Setujui atau Tolak untuk memproses pengajuan Pending.'
            );
        }

        if ($next === 'Completed') {
            $event->loadMissing(['peserta', 'progress']);
            $blockers = $event->completionBlockers();

            if ($blockers !== []) {
                return back()->with(
                    'error',
                    'Event belum bisa di-Complete. '.implode(' ', $blockers)
                );
            }
        }

        $data = ['status_event' => $next];

        if ($next === 'Rejected') {
            $request->validate([
                'alasan_penolakan' => ['required', 'string', 'min:10', 'max:1000'],
            ], [
                'alasan_penolakan.required' => 'Alasan penolakan wajib diisi saat menolak event.',
                'alasan_penolakan.min' => 'Alasan penolakan minimal 10 karakter.',
            ]);
            $data['alasan_penolakan'] = $request->alasan_penolakan;
            $data['ditinjau_pada'] = now();
            $data['ditinjau_oleh'] = $request->user()->id;
        } else {
            $data['alasan_penolakan'] = null;
        }

        $event->update($data);

        if ($next === 'Rejected') {
            NotificationService::notifyClient(
                'event_rejected',
                $event,
                "Event \"{$event->nama_event}\" ditolak. Alasan: {$request->alasan_penolakan}"
            );
        } elseif ($next === 'Completed') {
            NotificationService::notifyClient(
                'event_completed',
                $event,
                "Event \"{$event->nama_event}\" telah ditandai Completed."
            );
        }

        return back()->with('success', 'Status event berhasil diperbarui.');
    }

    public function storeProgress(Request $request, Event $event): RedirectResponse
    {
        $request->validate([
            'nama_tahapan' => ['required', 'string', 'max:255'],
            'status_tahapan' => ['required', Rule::in([...self::TAHAPAN_STATUSES, 'On Progress'])],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        EventProgress::create([
            'id_event' => $event->id,
            'nama_tahapan' => $request->nama_tahapan,
            'status_tahapan' => $this->normalizeTahapanStatus($request->status_tahapan),
            'catatan' => $request->catatan,
            'urutan' => $event->progress()->max('urutan') + 1,
        ]);

        return back()->with('success', 'Progress berhasil ditambahkan.');
    }

    public function applyProgressTemplate(Event $event): RedirectResponse
    {
        $template = config('runflow.progress_template', []);
        $existing = $event->progress()->pluck('nama_tahapan')->map(fn ($name) => strtolower($name))->all();
        $nextOrder = (int) $event->progress()->max('urutan') + 1;
        $created = 0;

        foreach ($template as $step) {
            if (in_array(strtolower($step), $existing, true)) {
                continue;
            }

            EventProgress::create([
                'id_event' => $event->id,
                'nama_tahapan' => $step,
                'status_tahapan' => 'Pending',
                'catatan' => null,
                'urutan' => $nextOrder++,
            ]);

            $created++;
        }

        if ($created === 0) {
            return back()->with('success', 'Template progress sudah pernah diterapkan.');
        }

        return back()->with('success', "{$created} tahapan template berhasil ditambahkan.");
    }

    public function updateProgress(Request $request, EventProgress $progress)
    {
        // Field bersifat "sometimes" supaya status bisa diganti sendiri (dari tombol status)
        // tanpa harus mengirim ulang nama dan catatan.
        $validated = $request->validate([
            'nama_tahapan' => ['sometimes', 'required', 'string', 'max:255'],
            'status_tahapan' => ['sometimes', 'required', Rule::in([...self::TAHAPAN_STATUSES, 'On Progress'])],
            'catatan' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ]);

        if (isset($validated['status_tahapan'])) {
            $validated['status_tahapan'] = $this->normalizeTahapanStatus($validated['status_tahapan']);
        }

        $progress->update($validated);

        if ($request->expectsJson()) {
            $event = $progress->event()->with('progress')->first();

            return response()->json([
                'id' => $progress->id,
                'status_tahapan' => $progress->status_tahapan,
                'done' => $event->progress->where('status_tahapan', 'Done')->count(),
                'total' => $event->progress->count(),
            ]);
        }

        return back()->with('success', 'Tahapan disimpan.');
    }

    public function destroyProgress(EventProgress $progress): RedirectResponse
    {
        $progress->delete();

        return back()->with('success', 'Progress berhasil dihapus.');
    }

    public function reorderProgress(Request $request, Event $event)
    {
        $validated = $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['required', 'integer'],
        ]);

        $validIds = $event->progress()->pluck('id')->all();

        foreach ($validated['order'] as $index => $progressId) {
            if (! in_array((int) $progressId, $validIds, true)) {
                continue;
            }

            EventProgress::where('id', $progressId)
                ->where('id_event', $event->id)
                ->update(['urutan' => $index + 1]);
        }

        return response()->json(['message' => 'Urutan progress berhasil disimpan.']);
    }
}

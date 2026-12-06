<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Event extends Model
{
    protected $fillable = [
        'id_client',
        'nama_event',
        'kategori_event',
        'target_peserta',
        'tanggal_event',
        'lokasi',
        'link_rute',
        'lokasi_rpc',
        'rpc_mulai',
        'rpc_selesai',
        'file_tor',
        'status_event',
        'alasan_penolakan',
        'ditinjau_pada',
        'ditinjau_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_event' => 'date',
            'rpc_mulai' => 'date',
            'rpc_selesai' => 'date',
            'ditinjau_pada' => 'datetime',
        ];
    }

    /** Nomor event bergaya nomor dada pelari: #0042. */
    public function nomorBib(): string
    {
        return '#' . str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    /** Waktu flag-off paling awal (dari jam start kategori), atau null kalau belum diisi. */
    public function flagOffAt(): ?\Illuminate\Support\Carbon
    {
        $jam = $this->kategoriLomba->pluck('jam_start')->filter()->sort()->first();

        return $jam ? $this->tanggal_event->copy()->setTimeFromTimeString($jam) : null;
    }

    /** "3–4 Januari 2027", atau null kalau jadwal race pack belum diisi. */
    public function jadwalRpcLabel(): ?string
    {
        if (! $this->rpc_mulai) {
            return null;
        }
        $mulai = $this->rpc_mulai->locale('id');
        $selesai = $this->rpc_selesai?->locale('id');
        if (! $selesai || $selesai->isSameDay($mulai)) {
            return $mulai->translatedFormat('l, d F Y');
        }
        if ($mulai->isSameMonth($selesai)) {
            return $mulai->translatedFormat('d') . '–' . $selesai->translatedFormat('d F Y');
        }

        return $mulai->translatedFormat('d M') . ' – ' . $selesai->translatedFormat('d M Y');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_client');
    }

    public function ditinjauOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditinjau_oleh');
    }

    public function progress(): HasMany
    {
        return $this->hasMany(EventProgress::class, 'id_event')->orderBy('urutan')->orderBy('id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'id_event');
    }

    public function aiChats(): HasMany
    {
        return $this->hasMany(AiChat::class, 'id_event')->oldest();
    }

    public function peserta(): HasMany
    {
        return $this->hasMany(PesertaEvent::class, 'id_event');
    }

    public function kategoriLomba(): HasMany
    {
        return $this->hasMany(EventKategoriLomba::class, 'id_event')->orderBy('urutan');
    }

    public function review(): HasOne
    {
        return $this->hasOne(EoReview::class, 'id_event');
    }

    /** @var list<string> */
    public const STATUSES = ['Pending', 'In Progress', 'Completed', 'Rejected'];

    /**
     * Allowed next statuses from the current status (EO-driven workflow).
     *
     * Pending  → In Progress | Rejected  (via approve / reject)
     * In Progress → Completed | Rejected
     * Rejected → In Progress             (via unreject)
     * Completed → (terminal)
     *
     * @return list<string>
     */
    public function allowedTransitions(): array
    {
        return match ($this->status_event) {
            'Pending' => ['In Progress', 'Rejected'],
            'In Progress' => ['Completed', 'Rejected'],
            'Rejected' => ['In Progress'],
            'Completed' => [],
            default => [],
        };
    }

    public function canTransitionTo(string $status): bool
    {
        return in_array($status, $this->allowedTransitions(), true);
    }

    /**
     * Event may be marked Completed only when participant data exists
     * and every progress step is Done (at least one step required).
     */
    public function canBeCompleted(): bool
    {
        return $this->completionBlockers() === [];
    }

    /**
     * Human-readable reasons why Completed is not allowed yet.
     *
     * @return list<string>
     */
    public function completionBlockers(): array
    {
        $blockers = [];

        if (! $this->peserta()->exists()) {
            $blockers[] = 'Impor data peserta terlebih dahulu.';
        }

        $progress = $this->relationLoaded('progress')
            ? $this->progress
            : $this->progress()->get();

        if ($progress->isEmpty()) {
            $blockers[] = 'Tambahkan dan selesaikan tahapan progress terlebih dahulu.';
        } else {
            $unfinished = $progress->reject(fn ($p) => $p->status_tahapan === 'Done')->count();
            if ($unfinished > 0) {
                $blockers[] = "Masih ada {$unfinished} tahapan progress yang belum Done.";
            }
        }

        return $blockers;
    }

    public function isPending(): bool
    {
        return $this->status_event === 'Pending';
    }

    public function isRejected(): bool
    {
        return $this->status_event === 'Rejected';
    }

    public function isCompleted(): bool
    {
        return $this->status_event === 'Completed';
    }

    public function isInProgress(): bool
    {
        return $this->status_event === 'In Progress';
    }

    public function analyticsReady(): bool
    {
        return in_array($this->status_event, ['In Progress', 'Completed'], true)
            && $this->peserta()->exists();
    }

    public function isIncompleteData(): bool
    {
        return $this->status_event === 'In Progress'
            && (! $this->peserta()->exists() || $this->progress()->count() === 0);
    }

    public function getTotalKuotaKategoriAttribute(): int
    {
        return $this->kategoriLomba->sum('kuota');
    }

    public function getJumlahPesertaAttribute(): int
    {
        return $this->peserta()->count();
    }

    public function getDemografiGenderAttribute(): array
    {
        return $this->peserta()
            ->selectRaw('gender, COUNT(*) as total')
            ->groupBy('gender')
            ->pluck('total', 'gender')
            ->toArray();
    }

    public function getDemografiKategoriAttribute(): array
    {
        return $this->peserta()
            ->selectRaw('kategori, COUNT(*) as total')
            ->groupBy('kategori')
            ->pluck('total', 'kategori')
            ->toArray();
    }

    public function getDemografiUsiaAttribute(): array
    {
        return $this->peserta()
            ->selectRaw("
                SUM(CASE WHEN usia < 20 THEN 1 ELSE 0 END) as 'under 20',
                SUM(CASE WHEN usia BETWEEN 20 AND 29 THEN 1 ELSE 0 END) as '20-29',
                SUM(CASE WHEN usia BETWEEN 30 AND 39 THEN 1 ELSE 0 END) as '30-39',
                SUM(CASE WHEN usia BETWEEN 40 AND 49 THEN 1 ELSE 0 END) as '40-49',
                SUM(CASE WHEN usia >= 50 THEN 1 ELSE 0 END) as '50+'
            ")
            ->first()
            ?->toArray() ?? [];
    }
}

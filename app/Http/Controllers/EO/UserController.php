<?php

namespace App\Http\Controllers\EO;

use App\Http\Controllers\Controller;
use App\Models\EoReview;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::where('role', 'Client')
            ->with('clientProfile')
            ->withCount('events')
            ->when($request->filled('q'), function ($q) use ($request) {
                $cari = trim((string) $request->q);
                $q->where(fn ($w) => $w->where('name', 'like', "%{$cari}%")
                    ->orWhere('email', 'like', "%{$cari}%")
                    ->orWhereHas('clientProfile', fn ($p) => $p->where('nama_instansi', 'like', "%{$cari}%")));
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('eo.users.index', compact('users'));
    }

    public function show(User $user): View
    {
        abort_unless($user->isClient(), 404);

        $user->load('clientProfile');
        $events = $user->events()->with('progress')->withCount('peserta')->latest('tanggal_event')->get();
        $reviews = EoReview::with('event')->where('id_client', $user->id)->latest()->get();

        $ringkasan = [
            'total'     => $events->count(),
            'aktif'     => $events->whereIn('status_event', ['Pending', 'In Progress'])->count(),
            'selesai'   => $events->where('status_event', 'Completed')->count(),
            'ditolak'   => $events->where('status_event', 'Rejected')->count(),
            'peserta'   => (int) $events->sum('peserta_count'),
            'rating'    => $reviews->isNotEmpty() ? round($reviews->avg('rating'), 1) : null,
        ];

        return view('eo.users.show', compact('user', 'events', 'reviews', 'ringkasan'));
    }

    public function toggleStatus(User $user): RedirectResponse
    {
        // Hanya akun Client yang boleh diubah dari halaman ini, bukan sesama EO.
        abort_unless($user->isClient(), 403);

        $newStatus = $user->status_akun === 'Aktif' ? 'Nonaktif' : 'Aktif';
        $user->update(['status_akun' => $newStatus]);

        return back()->with('success', "Status akun {$user->name} diubah menjadi {$newStatus}.");
    }
}

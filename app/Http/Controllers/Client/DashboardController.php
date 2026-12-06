<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $stats = [
            'total'       => $user->events()->count(),
            'pending'     => $user->events()->where('status_event', 'Pending')->count(),
            'in_progress' => $user->events()->where('status_event', 'In Progress')->count(),
            'done'        => $user->events()->where('status_event', 'Completed')->count(),
        ];

        // Ringkasan peserta untuk event yang sedang disiapkan (Pending / In Progress)
        $activeEvents = $user->events()
            ->whereIn('status_event', ['Pending', 'In Progress'])
            ->withCount('peserta')
            ->get(['id', 'target_peserta']);
        $stats['peserta'] = (int) $activeEvents->sum('peserta_count');
        $stats['target']  = (int) $activeEvents->sum('target_peserta');

        $query = $user->events()->with('progress')->withCount('peserta')->latest();

        if ($request->filled('status')) {
            $query->where('status_event', $request->status);
        }

        if ($request->filled('q')) {
            $query->where('nama_event', 'like', '%' . $request->q . '%');
        }

        $events = $query->paginate(10)->withQueryString();

        $upcomingEvent = $user->events()
            ->with('progress')
            ->where('tanggal_event', '>=', now()->toDateString())
            ->whereIn('status_event', ['Pending', 'In Progress'])
            ->orderBy('tanggal_event')
            ->first();

        $unreadCount = Message::whereHas('event', fn ($q) => $q->where('id_client', $user->id))
            ->where('id_pengirim', '!=', $user->id)
            ->whereNull('read_at')
            ->count();

        return view('client.dashboard', compact('events', 'stats', 'upcomingEvent', 'unreadCount'));
    }
}

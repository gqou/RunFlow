<?php

namespace App\Http\Controllers\EO;

use App\Http\Controllers\Controller;
use App\Models\EoReview;
use App\Models\Event;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $stats = [
            'total_events'  => Event::count(),
            'pending'       => Event::where('status_event', 'Pending')->count(),
            'in_progress'   => Event::where('status_event', 'In Progress')->count(),
            'done'          => Event::where('status_event', 'Completed')->count(),
        ];

        $query = Event::with(['client.clientProfile', 'progress'])->withCount('peserta')->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_event', 'like', '%' . $search . '%')
                    ->orWhereHas('client', fn ($c) => $c
                        ->where('name', 'like', '%' . $search . '%')
                        ->orWhere('email', 'like', '%' . $search . '%'));
            });
        }

        if ($request->filled('status')) {
            $query->where('status_event', $request->status);
        }

        $events = $query->paginate(10)->withQueryString();

        $upcomingEvent = Event::with('progress')
            ->where('tanggal_event', '>=', now()->toDateString())
            ->whereIn('status_event', ['Pending', 'In Progress'])
            ->orderBy('tanggal_event')
            ->first();

        $unreadCount = Message::where('id_pengirim', '!=', $request->user()->id)
            ->whereNull('read_at')
            ->count();

        $rating = [
            'rata'    => EoReview::avg('rating'),
            'jumlah'  => EoReview::count(),
            'sebaran' => EoReview::selectRaw('rating, COUNT(*) as n')->groupBy('rating')->pluck('n', 'rating'),
            'terbaru' => EoReview::with(['event', 'client.clientProfile'])->latest()->take(3)->get(),
        ];

        return view('eo.dashboard', compact('stats', 'events', 'upcomingEvent', 'unreadCount', 'rating'));
    }
}

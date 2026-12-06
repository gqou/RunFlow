<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Message;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class MessageController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        // Ambil event milik client yang punya pesan
        // Load semua pesan agar bisa hitung unread + ambil preview terbaru
        $conversations = $user->events()
            ->whereHas('messages')
            ->with(['messages' => fn ($q) => $q->with('pengirim')->latest()])
            ->get()
            ->sortByDesc(fn ($event) => $event->messages->first()?->created_at)
            ->values();

        return view('client.messages.index', compact('conversations'));
    }

    public function fetch(Request $request, Event $event): JsonResponse
    {
        $this->authorize('view', $event);

        $afterId = $request->integer('after_id', 0);
        $since = $request->query('since');
        $sinceAt = filled($since) ? Carbon::parse($since) : null;

        $messages = $event->messages()
            ->with('pengirim')
            ->where(function ($query) use ($afterId, $sinceAt) {
                $query->where('id', '>', $afterId);

                if ($sinceAt) {
                    $query->orWhere(function ($deletedQuery) use ($sinceAt) {
                        $deletedQuery->whereNotNull('deleted_at')
                            ->where('deleted_at', '>=', $sinceAt);
                    });
                }
            })
            ->orderBy('id')
            ->get()
            ->map(fn (Message $msg) => $msg->toChatPayload($request->user()->id))
            ->values();

        return response()->json($messages);
    }

    public function store(Request $request, Event $event): JsonResponse|RedirectResponse
    {
        $this->authorize('view', $event);

        $validated = $request->validate([
            'isi_pesan' => ['nullable', 'required_without:attachment', 'string', 'max:2000'],
            'attachment' => [
                'nullable',
                'required_without:isi_pesan',
                'file',
                'mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,csv,txt,zip',
                'max:10240',
            ],
        ]);

        $attachmentPath = null;

        try {
            $file = $request->file('attachment');
            $attachmentPath = $file?->store("chat-attachments/{$event->id}", 'local');

            if ($file && ! $attachmentPath) {
                throw new RuntimeException('Lampiran gagal disimpan.');
            }

            $msg = Message::create([
                'id_event' => $event->id,
                'id_pengirim' => $request->user()->id,
                'isi_pesan' => $validated['isi_pesan'] ?? null,
                'attachment_path' => $attachmentPath,
                'attachment_name' => $file
                    ? Str::limit(basename($file->getClientOriginalName()), 255, '')
                    : null,
                'attachment_mime' => $file?->getMimeType(),
                'attachment_size' => $file?->getSize(),
            ]);
        } catch (Throwable $exception) {
            if ($attachmentPath) {
                Storage::disk('local')->delete($attachmentPath);
            }

            throw $exception;
        }

        $msg->setRelation('pengirim', $request->user());
        NotificationService::notifyNewMessage($msg, $event, $request->user());

        if ($request->expectsJson()) {
            return response()->json($msg->toChatPayload($request->user()->id), 201);
        }

        return back()->with('success', 'Pesan berhasil dikirim.');
    }

    public function destroy(Request $request, Event $event, Message $message): JsonResponse
    {
        $this->authorize('view', $event);

        abort_unless($message->id_event === $event->id, 404);
        abort_unless($message->id_pengirim === $request->user()->id, 403);

        $message->loadMissing('pengirim');
        $message->deleteForEveryone();

        return response()->json($message->fresh('pengirim')->toChatPayload($request->user()->id));
    }
}

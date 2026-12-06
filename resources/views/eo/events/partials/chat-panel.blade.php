<div id="eo-msg-chat-body" class="flex-1 overflow-y-auto overflow-x-hidden px-5 py-5 space-y-5 bg-slate-50/70">
    @forelse($event->messages as $msg)
    @php $isMe = $msg->id_pengirim === auth()->id(); @endphp
    <div class="flex items-end gap-2 {{ $isMe ? 'flex-row-reverse' : '' }}"
         data-msg-id="{{ $msg->id }}"
         {{ isset($firstUnreadId) && $msg->id === $firstUnreadId ? 'id=eo-msg-first-unread' : '' }}>
        <div class="w-8 h-8 rounded-full shrink-0 flex items-center justify-center text-white text-xs font-bold shadow-xs {{ $isMe ? 'bg-primary-600' : 'bg-slate-500' }}">
            {{ strtoupper(substr($msg->pengirim->name, 0, 1)) }}
        </div>
        <div class="min-w-0 max-w-[75%] space-y-1">
            <p class="text-xs text-slate-500 {{ $isMe ? 'text-right' : '' }} px-1">
                {{ $isMe ? 'Anda' : $msg->pengirim->name }}, {{ $msg->created_at->format('H.i') }}
            </p>
            <div class="msg-bubble px-4 py-3 text-sm leading-relaxed shadow-xs break-words {{ $msg->isDeleted() ? ($isMe ? 'bg-primary-600/70 text-white/80 italic rounded-2xl rounded-br-sm' : 'bg-white text-slate-500 italic rounded-2xl rounded-bl-sm border border-slate-200') : ($isMe ? 'bg-primary-600 text-white rounded-2xl rounded-br-sm' : 'bg-white text-slate-800 rounded-2xl rounded-bl-sm border border-slate-200') }}">
                @if($msg->isDeleted())
                    <div>Pesan dihapus</div>
                @else
                    @if($msg->attachment_path)
                        <a href="{{ route('messages.attachment', $msg) }}"
                           class="block mb-2 {{ $isMe ? 'text-white' : 'text-slate-800' }}"
                           target="{{ $msg->attachmentIsImage() ? '_blank' : '_self' }}">
                            @if($msg->attachmentIsImage())
                                <img src="{{ route('messages.attachment', $msg) }}"
                                     alt="{{ $msg->attachment_name }}"
                                     class="max-w-full max-h-64 rounded-xl object-contain bg-black/5">
                            @else
                                <span class="flex items-center gap-2 rounded-xl px-3 py-2 {{ $isMe ? 'bg-white/15' : 'bg-slate-100' }}">
                                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.2 7.8l-6.4 6.4a2 2 0 102.8 2.8l7.1-7.1a4 4 0 10-5.7-5.7L5.9 11.3a6 6 0 108.5 8.5l5.7-5.7"/>
                                    </svg>
                                    <span class="min-w-0">
                                        <span class="block truncate font-semibold">{{ $msg->attachment_name }}</span>
                                        <span class="block text-xs opacity-75">{{ number_format(($msg->attachment_size ?? 0) / 1024, 1) }} KB</span>
                                    </span>
                                </span>
                            @endif
                        </a>
                    @endif
                    @if($msg->isi_pesan)
                        <div>{{ $msg->isi_pesan }}</div>
                    @endif
                @endif
            </div>
            @if($isMe && ! $msg->isDeleted())
                <button type="button"
                        class="msg-delete-btn text-xs text-slate-500 hover:text-red-500 px-1 transition-colors"
                        data-msg-id="{{ $msg->id }}">
                    Hapus
                </button>
            @endif
        </div>
    </div>
    @empty
    <div class="flex flex-col items-center justify-center h-full py-8 text-center" id="eo-empty-msg">
        <div class="w-12 h-12 bg-white border border-slate-200 rounded-2xl flex items-center justify-center mx-auto mb-3 shadow-xs">
            <svg class="w-6 h-6 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
            </svg>
        </div>
        <p class="text-slate-500 font-semibold text-sm">Belum ada pesan</p>
        <p class="text-slate-500 text-xs mt-1">Kirim pesan pertama ke Client</p>
    </div>
    @endforelse
</div>

<div class="bg-white border-t border-slate-100 px-4 py-3 shrink-0">
    <form id="eo-msg-form" class="flex items-end gap-2" enctype="multipart/form-data">
        @csrf
        <input id="eo-msg-file" name="attachment" type="file" class="hidden"
               accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,.zip">
        <button type="button" id="eo-msg-file-btn"
                class="w-10 h-10 text-slate-500 hover:text-primary-600 hover:bg-primary-50 rounded-full flex items-center justify-center shrink-0 transition-colors self-end"
                title="Lampirkan gambar atau file">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.2 7.8l-6.4 6.4a2 2 0 102.8 2.8l7.1-7.1a4 4 0 10-5.7-5.7L5.9 11.3a6 6 0 108.5 8.5l5.7-5.7"/>
            </svg>
        </button>
        <textarea
            id="eo-msg-input"
            rows="1"
            autocomplete="off"
            maxlength="2000"
            class="flex-1 px-4 py-3 text-sm text-slate-800 bg-slate-50 border border-slate-200 rounded-2xl resize-none focus:outline-hidden focus:ring-2 focus:ring-primary-300 focus:border-primary-200 placeholder:text-slate-400 transition-all leading-relaxed"
            placeholder="Balas pesan client…"
            oninput="this.style.height='auto'; this.style.height=Math.min(this.scrollHeight,96)+'px';"
            style="max-height:96px; overflow-y:auto;"
        ></textarea>
        <button type="submit" id="eo-msg-btn"
            class="w-10 h-10 bg-primary-600 hover:bg-primary-700 disabled:bg-primary-300 text-white rounded-full flex items-center justify-center shrink-0 transition-all shadow-xs hover:shadow-sm active:scale-95 self-end"
            title="Kirim">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 12h14M12 5l7 7-7 7"/>
            </svg>
        </button>
    </form>
    <div id="eo-msg-file-preview" class="hidden mt-2 px-2 py-1.5 bg-slate-50 rounded-lg text-xs text-slate-600 items-center gap-2">
        <span id="eo-msg-file-name" class="truncate flex-1"></span>
        <button type="button" id="eo-msg-file-remove" class="text-red-500 hover:text-red-700 font-semibold">Hapus</button>
    </div>
    <p id="eo-msg-error" class="hidden text-xs text-red-600 mt-1.5 px-1"></p>
    <p class="text-xs text-slate-500 mt-1.5 px-1">Maks. 10 MB · Enter untuk kirim, Shift+Enter untuk baris baru</p>
</div>

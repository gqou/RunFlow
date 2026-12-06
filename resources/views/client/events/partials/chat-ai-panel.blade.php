<div id="ai-chat-body" class="flex-1 overflow-y-auto overflow-x-hidden px-5 py-5 space-y-5 bg-slate-50/70">
    @forelse($event->aiChats as $aiChat)
        <div class="flex items-end gap-2 flex-row-reverse">
            <div class="w-8 h-8 bg-primary-600 rounded-full shrink-0 flex items-center justify-center text-white text-xs font-bold shadow-xs">
                {{ strtoupper(substr($aiChat->user->name ?? auth()->user()->name, 0, 1)) }}
            </div>
            <div class="max-w-[72%] space-y-1">
                <p class="text-xs text-slate-500 text-right px-1">
                    Anda, {{ $aiChat->created_at->format('H.i') }}
                </p>
                <div class="bg-primary-600 text-white px-4 py-3 rounded-2xl rounded-br-sm text-sm leading-relaxed shadow-xs">
                    {{ $aiChat->pertanyaan }}
                </div>
            </div>
        </div>

        <div class="flex items-end gap-2">
            <div class="w-8 h-8 bg-white border border-primary-200 rounded-full shrink-0 flex items-center justify-center shadow-xs">
                <svg class="w-4 h-4 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
                </svg>
            </div>
            <div class="flex-1 min-w-0 space-y-1">
                <p class="text-xs text-slate-500 px-1">
                    Asisten AI, {{ $aiChat->created_at->format('H.i') }}
                </p>
                <div class="bg-white border border-slate-200 px-5 py-4 rounded-2xl rounded-bl-sm shadow-xs min-w-0">
                    <div class="ai-response-content ai-markdown text-sm text-slate-700 leading-relaxed"
                        data-raw="{{ e($aiChat->jawaban) }}"></div>
                </div>
            </div>
        </div>
    @empty
        <div class="flex flex-col h-full justify-center py-3">
            <div class="text-center px-3 mb-5">
                <div class="w-12 h-12 bg-white border border-primary-100 rounded-2xl flex items-center justify-center mx-auto mb-3 shadow-xs">
                    <svg class="w-6 h-6 text-primary-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
                    </svg>
                </div>
                <p class="font-semibold text-slate-800 text-sm mb-1">Butuh insight untuk event ini?</p>
                <p class="text-xs text-slate-500 leading-relaxed">Pilih pertanyaan cepat atau tulis pertanyaan sendiri di bawah.</p>
            </div>

            <div class="grid grid-cols-1 gap-3">
                <button type="button" onclick="fillPrompt('Bagaimana progres pendaftaran peserta saat ini?')"
                    class="text-left bg-white hover:bg-primary-50 border border-slate-200 hover:border-primary-200 px-4 py-3 rounded-xl transition-colors group">
                    <p class="text-xs font-semibold text-slate-700 group-hover:text-primary-700">Progres pendaftaran</p>
                    <p class="text-xs text-slate-500 mt-1">Ringkasan performa pendaftaran peserta</p>
                </button>
                <button type="button" onclick="fillPrompt('Kategori lomba mana yang paling diminati peserta?')"
                    class="text-left bg-white hover:bg-primary-50 border border-slate-200 hover:border-primary-200 px-4 py-3 rounded-xl transition-colors group">
                    <p class="text-xs font-semibold text-slate-700 group-hover:text-primary-700">Kategori terpopuler</p>
                    <p class="text-xs text-slate-500 mt-1">Lihat minat peserta per kategori lomba</p>
                </button>
                <button type="button" onclick="fillPrompt('Berikan rekomendasi strategi promosi untuk mencapai target peserta.')"
                    class="text-left bg-white hover:bg-primary-50 border border-slate-200 hover:border-primary-200 px-4 py-3 rounded-xl transition-colors group">
                    <p class="text-xs font-semibold text-slate-700 group-hover:text-primary-700">Rekomendasi strategi</p>
                    <p class="text-xs text-slate-500 mt-1">Saran aksi untuk mencapai target event</p>
                </button>
            </div>
        </div>
    @endforelse
</div>

@php
    $aiBatas = (int) config('services.llm.daily_limit', 0);
    $aiSisa = $aiBatas > 0
        ? max(0, $aiBatas - \App\Models\AiChat::where('id_user', auth()->id())->where('created_at', '>=', now()->startOfDay())->count())
        : null;
    $aiDataTerakhir = $event->peserta->max('updated_at');
@endphp
<div class="bg-white border-t border-slate-100 px-4 py-3 shrink-0">
    <form id="ai-chat-form" class="flex items-end gap-2"
          data-url="{{ route('client.events.chat', $event) }}"
          data-csrf="{{ csrf_token() }}">
        <textarea
            name="pertanyaan"
            id="ai-textarea"
            rows="1"
            maxlength="500"
            class="flex-1 px-4 py-3 text-sm text-slate-800 bg-slate-50 border border-slate-200 rounded-2xl resize-none focus:outline-hidden focus:ring-2 focus:ring-primary-300 focus:border-primary-200 placeholder:text-slate-400 transition-all leading-relaxed"
            placeholder="Tanya tentang event ini..."
            @if($aiSisa === 0) disabled @endif
            oninput="this.style.height='auto'; this.style.height=Math.min(this.scrollHeight,96)+'px'; document.getElementById('char-count').textContent=this.value.length;"
            style="max-height:96px; overflow-y:auto;"
        ></textarea>
        <button type="submit" id="ai-submit-btn" @if($aiSisa === 0) disabled @endif
            class="w-10 h-10 bg-primary-600 hover:bg-primary-700 disabled:bg-primary-300 text-white rounded-full flex items-center justify-center shrink-0 transition-all shadow-xs hover:shadow-sm active:scale-95 self-end"
            aria-label="Kirim pertanyaan">
            {{-- Icon kirim --}}
            <svg id="ai-send-icon" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 12h14M12 5l7 7-7 7"/>
            </svg>
            {{-- Icon loading --}}
            <svg id="ai-loading-icon" class="w-4 h-4 animate-spin hidden" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/>
            </svg>
        </button>
    </form>
    <div class="flex items-center justify-between gap-3 mt-1.5 px-1">
        <p class="text-xs text-slate-600">
            @if($aiDataTerakhir)
                Data peserta per {{ $aiDataTerakhir->locale('id')->translatedFormat('d M Y H.i') }}.
            @else
                Belum ada data peserta, AI hanya menjawab dari info event.
            @endif
            @if($aiSisa !== null)
                <span id="ai-quota" class="{{ $aiSisa <= 3 ? 'text-accent-700 font-semibold' : '' }}" aria-live="polite">
                    {{ $aiSisa > 0 ? "Sisa {$aiSisa} pertanyaan hari ini." : 'Kuota pertanyaan hari ini habis, terisi lagi besok.' }}
                </span>
            @endif
        </p>
        <p class="text-xs text-slate-500"><span id="char-count">0</span>/500</p>
    </div>
</div>

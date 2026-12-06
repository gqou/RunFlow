@extends('layouts.auth')

@section('title', 'Login')

@section('hero_title')
Kelola event lari<br>dari satu tempat
@endsection

@section('hero_subtitle')
Pantau progress, kelola peserta, dan komunikasi dengan EO — semua terintegrasi dalam satu dashboard.
@endsection

@section('content')
<div>
    <div class="mb-7">
        <h2 class="text-[1.65rem] font-extrabold text-slate-900 tracking-tight leading-tight">Masuk ke akun Anda</h2>
        <p class="text-slate-500 text-sm mt-1.5">Selamat datang kembali. Lanjutkan kelola event Anda.</p>
    </div>

    @if(session('status'))
        <div class="mb-5 border-l-4 border-teal-600 bg-teal-50 rounded-r-xl px-4 py-3 text-sm text-slate-800" role="status">
            {{ session('status') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mb-5 flex gap-3 p-3.5 bg-red-50 border border-red-100 rounded-xl text-red-600 text-sm">
            <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <div>
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        </div>
    @endif

    <x-google-auth-button label="Masuk dengan Google" class="mb-5" />

    <div class="relative mb-5">
        <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-slate-200"></div></div>
        <div class="relative flex justify-center text-xs"><span class="bg-white px-3 text-slate-500 font-medium">atau masuk dengan email</span></div>
    </div>

    <form method="POST" action="/login" class="space-y-4" id="login-form">
        @csrf

        <div>
            <label for="email" class="block text-sm font-semibold text-slate-700 mb-1.5">Email</label>
            <div class="auth-input flex items-center gap-2.5 bg-slate-50 border border-slate-200 rounded-xl px-3.5 transition-all duration-200">
                <svg class="w-[18px] h-[18px] text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    class="flex-1 bg-transparent py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-hidden"
                    placeholder="nama@email.com"
                >
            </div>
        </div>

        <div>
            <label for="password" class="block text-sm font-semibold text-slate-700 mb-1.5">Password</label>
            <div class="auth-input flex items-center gap-2.5 bg-slate-50 border border-slate-200 rounded-xl px-3.5 transition-all duration-200">
                <svg class="w-[18px] h-[18px] text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                <input
                    type="password"
                    id="password"
                    name="password"
                    required
                    class="flex-1 bg-transparent py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-hidden"
                    placeholder="••••••••"
                >
            </div>
        </div>

        <div class="flex items-center justify-between pt-0.5">
            <label class="flex items-center gap-2 cursor-pointer group">
                <input type="checkbox" id="remember" name="remember" class="rounded-sm border-slate-300 text-primary-600 focus:ring-primary-500/30">
                <span class="text-sm text-slate-600 group-hover:text-slate-800 transition-colors">Ingat saya</span>
            </label>
            <a href="{{ route('password.request') }}" class="text-sm font-semibold text-primary-700 underline decoration-primary-300 hover:decoration-current underline-offset-2">Lupa password?</a>
        </div>

        <button type="submit" class="btn-primary w-full py-3">
            Masuk ke RunFlow
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500">
        Belum punya akun Client?
        <a href="{{ route('register') }}" class="text-primary-600 hover:text-primary-700 font-bold underline decoration-primary-300 hover:decoration-current underline-offset-2">Daftar gratis</a>
    </p>

    @if(app()->environment('local'))
    {{-- Akun demo hanya tampil di mode lokal (APP_ENV=local) --}}
    <div class="mt-7 pt-6 border-t border-slate-100">
        <p class="text-xs font-semibold text-slate-500 text-center mb-3">Coba akun demo</p>
        <div class="grid grid-cols-2 gap-2.5">
            <button type="button" data-demo-email="bumn.client@gmail.com" data-demo-password="password123"
                class="demo-fill group text-left bg-slate-50 hover:bg-primary-50 border border-slate-200 hover:border-primary-200 rounded-xl p-3 transition-all duration-200 hover:shadow-xs">
                <div class="flex items-center gap-2 mb-1.5">
                    <span class="w-6 h-6 rounded-lg bg-primary-100 group-hover:bg-primary-200 flex items-center justify-center transition-colors">
                        <svg class="w-3 h-3 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    </span>
                    <p class="font-bold text-slate-800 text-xs">Client</p>
                </div>
                <p class="text-xs text-slate-500 truncate">bumn.client@gmail.com</p>
                <p class="text-xs text-primary-500 font-semibold mt-1.5 opacity-0 group-hover:opacity-100 transition-opacity">Klik untuk isi otomatis</p>
            </button>
            <button type="button" data-demo-email="galang@ayamsayur.id" data-demo-password="password123"
                class="demo-fill group text-left bg-slate-50 hover:bg-accent-50 border border-slate-200 hover:border-accent-200 rounded-xl p-3 transition-all duration-200 hover:shadow-xs">
                <div class="flex items-center gap-2 mb-1.5">
                    <span class="w-6 h-6 rounded-lg bg-accent-100 group-hover:bg-accent-100 flex items-center justify-center transition-colors">
                        <svg class="w-3 h-3 text-accent-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </span>
                    <p class="font-bold text-slate-800 text-xs">Event Organizer</p>
                </div>
                <p class="text-xs text-slate-500 truncate">galang@ayamsayur.id</p>
                <p class="text-xs text-accent-600 font-semibold mt-1.5 opacity-0 group-hover:opacity-100 transition-opacity">Klik untuk isi otomatis</p>
            </button>
        </div>
    </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.demo-fill').forEach(btn => {
    btn.addEventListener('click', () => {
        document.getElementById('email').value = btn.dataset.demoEmail;
        document.getElementById('password').value = btn.dataset.demoPassword;
        document.getElementById('email').closest('.auth-input').classList.add('ring-2', 'ring-primary-500/20');
        document.getElementById('password').closest('.auth-input').classList.add('ring-2', 'ring-primary-500/20');
        setTimeout(() => {
            document.querySelectorAll('.auth-input').forEach(el => el.classList.remove('ring-2', 'ring-primary-500/20'));
        }, 600);
    });
});
</script>
@endpush

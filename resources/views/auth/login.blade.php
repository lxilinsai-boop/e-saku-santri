@extends('layouts.app')

@section('title', 'Masuk Akun')

@section('content')
<div class="max-w-md mx-auto my-6 sm:my-12">
    <div class="bg-white rounded-2xl shadow-xl border border-slate-100 overflow-hidden">
        <!-- Header Banner -->
        <div class="bg-emerald-900 px-6 py-8 text-center text-white relative">
            <div class="w-16 h-16 bg-amber-500 rounded-2xl flex items-center justify-center text-3xl mx-auto mb-3 shadow-lg">
                🕌
            </div>
            <h1 class="text-2xl font-extrabold tracking-tight">Masuk Aplikasi</h1>
            <p class="text-xs text-amber-200 mt-1">Uang Saku Santri - Pesantren Digital</p>
        </div>

        <form action="{{ route('login') }}" method="POST" class="p-6 space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-xs font-bold text-slate-700 uppercase mb-1">Alamat Email</label>
                <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus
                    class="w-full px-4 py-3 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-600 focus:border-emerald-600 text-sm shadow-sm transition"
                    placeholder="nama@email.com">
            </div>

            <div>
                <label for="password" class="block text-xs font-bold text-slate-700 uppercase mb-1">Kata Sandi</label>
                <div class="relative">
                    <input type="password" name="password" id="password" required
                        class="w-full pl-4 pr-11 py-3 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-600 focus:border-emerald-600 text-sm shadow-sm transition"
                        placeholder="••••••••">
                    <button type="button" onclick="togglePassword('password', this)" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-700 transition focus:outline-none" title="Tampilkan / Sembunyikan Kata Sandi">
                        <!-- Eye Open Icon -->
                        <svg class="w-5 h-5 eye-icon-open" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                        </svg>
                        <!-- Eye Slash Icon (Hidden initially) -->
                        <svg class="w-5 h-5 eye-icon-closed hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858-5.908a10.04 10.04 0 013.122-.363c4.478 0 8.268 2.943 9.542 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21M3 3l18 18"></path>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="flex items-center justify-between text-xs pt-1">
                <label class="flex items-center text-slate-600 cursor-pointer">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-emerald-700 focus:ring-emerald-600 mr-2">
                    Ingat Saya
                </label>
            </div>

            <button type="submit" class="w-full py-3.5 px-4 bg-emerald-800 hover:bg-emerald-900 text-amber-300 font-extrabold rounded-xl shadow-md hover:shadow-lg transition text-sm tracking-wide">
                MASUK SEKARANG &rarr;
            </button>
        </form>

        <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 text-center text-xs">
            <p class="text-slate-600">Belum punya akun Wali Santri? 
                <a href="{{ route('register') }}" class="font-bold text-emerald-800 hover:underline">Daftar Wali Santri</a>
            </p>
        </div>
    </div>

    <!-- Quick Demo Credentials Box -->
    <div class="mt-6 p-4 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 text-xs shadow-sm">
        <p class="font-extrabold text-amber-900 mb-2 text-sm flex items-center justify-between">
            <span class="flex items-center"><span class="mr-1">🔑</span> Akun Uji Coba (Demo Credentials):</span>
            <span class="text-[10px] text-amber-700 font-normal">(Klik untuk isi otomatis)</span>
        </p>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 font-mono">
            <button type="button" onclick="fillDemo('admin@pesantren.id', 'password123')" class="text-left bg-white hover:bg-amber-100/60 p-2 rounded border border-amber-200 transition group">
                <span class="font-bold text-emerald-900 group-hover:text-emerald-950 block text-[11px]">👨‍💼 Admin Pesantren</span>
                <span class="text-[11px] text-slate-600 block">admin@pesantren.id</span>
            </button>
            <button type="button" onclick="fillDemo('parent@gmail.com', 'password123')" class="text-left bg-white hover:bg-amber-100/60 p-2 rounded border border-amber-200 transition group">
                <span class="font-bold text-emerald-900 group-hover:text-emerald-950 block text-[11px]">👨‍👩‍👧 Wali Santri</span>
                <span class="text-[11px] text-slate-600 block">parent@gmail.com</span>
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function togglePassword(inputId, btn) {
        const input = document.getElementById(inputId);
        const openIcon = btn.querySelector('.eye-icon-open');
        const closedIcon = btn.querySelector('.eye-icon-closed');

        if (input.type === 'password') {
            input.type = 'text';
            openIcon.classList.add('hidden');
            closedIcon.classList.remove('hidden');
        } else {
            input.type = 'password';
            openIcon.classList.remove('hidden');
            closedIcon.classList.add('hidden');
        }
    }

    function fillDemo(email, pass) {
        document.getElementById('email').value = email;
        document.getElementById('password').value = pass;
    }
</script>
@endpush
@endsection

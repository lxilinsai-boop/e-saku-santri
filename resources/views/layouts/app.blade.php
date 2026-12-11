<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'E-Saku Santri') - Pesantren Digital</title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Amiri:ital,wght@0,700;1,400&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        emerald: {
                            50: '#ecfdf5',
                            100: '#d1fae5',
                            600: '#059669',
                            700: '#047857',
                            800: '#065f46',
                            900: '#064e3b',
                            950: '#022c22',
                        },
                        amber: {
                            400: '#fbbf24',
                            500: '#f59e0b',
                            600: '#d97706',
                            700: '#b45309',
                        }
                    },
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                        arabic: ['Amiri', 'serif'],
                    }
                }
            }
        }
    </script>

    <style>
        .tabular-nums {
            font-variant-numeric: tabular-nums;
        }
        @media print {
            .no-print { display: none !important; }
            .print-only { display: block !important; }
            body { background: white !important; color: black !important; }
        }
    </style>
</head>
<body class="bg-slate-50 font-sans text-slate-800 min-h-screen flex flex-col">

    <!-- Header Navbar -->
    <header class="bg-emerald-900 text-white shadow-md sticky top-0 z-40 no-print">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <!-- Brand & Logo -->
                <div class="flex items-center space-x-3">
                    <a href="{{ url('/') }}" class="flex items-center space-x-3 group">
                        <div class="w-10 h-10 rounded-xl bg-amber-500 flex items-center justify-center text-emerald-950 font-bold text-xl shadow-inner group-hover:scale-105 transition-transform">
                            🕌
                        </div>
                        <div>
                            <span class="text-lg font-extrabold tracking-tight text-white block leading-tight">E-Saku Santri</span>
                            <span class="text-xs text-amber-300 font-medium tracking-wide">Pesantren Keuangan Digital</span>
                        </div>
                    </a>
                </div>

                @auth
                <!-- Desktop Nav Links -->
                <nav class="hidden md:flex items-center space-x-1">
                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="px-3 py-2 rounded-lg text-sm font-semibold {{ request()->routeIs('admin.dashboard') ? 'bg-emerald-800 text-amber-300' : 'text-emerald-100 hover:bg-emerald-800' }}">
                            Dashboard
                        </a>
                        <a href="{{ route('admin.students.index') }}" class="px-3 py-2 rounded-lg text-sm font-semibold {{ request()->routeIs('admin.students.*') ? 'bg-emerald-800 text-amber-300' : 'text-emerald-100 hover:bg-emerald-800' }}">
                            Data Santri
                        </a>
                        <a href="{{ route('admin.withdrawals.create') }}" class="px-3 py-2 rounded-lg text-sm font-semibold bg-amber-500 text-emerald-950 hover:bg-amber-400 font-bold shadow-sm">
                            + Keluar Uang
                        </a>
                        <a href="{{ route('admin.manual_payments.index') }}" class="px-3 py-2 rounded-lg text-sm font-semibold {{ request()->routeIs('admin.manual_payments.*') ? 'bg-emerald-800 text-amber-300' : 'text-emerald-100 hover:bg-emerald-800' }}">
                            Verifikasi Topup
                        </a>
                        <a href="{{ route('admin.transactions.index') }}" class="px-3 py-2 rounded-lg text-sm font-semibold {{ request()->routeIs('admin.transactions.*') ? 'bg-emerald-800 text-amber-300' : 'text-emerald-100 hover:bg-emerald-800' }}">
                            Riwayat
                        </a>
                    @else
                        <a href="{{ route('parent.dashboard') }}" class="px-3 py-2 rounded-lg text-sm font-semibold {{ request()->routeIs('parent.dashboard') ? 'bg-emerald-800 text-amber-300' : 'text-emerald-100 hover:bg-emerald-800' }}">
                            Beranda
                        </a>
                        <a href="{{ route('parent.topup.create') }}" class="px-3 py-2 rounded-lg text-sm font-semibold bg-amber-500 text-emerald-950 hover:bg-amber-400 font-bold shadow-sm">
                            + Kirim Uang
                        </a>
                        <a href="{{ route('parent.transactions.index') }}" class="px-3 py-2 rounded-lg text-sm font-semibold {{ request()->routeIs('parent.transactions.*') ? 'bg-emerald-800 text-amber-300' : 'text-emerald-100 hover:bg-emerald-800' }}">
                            Riwayat Santri
                        </a>
                    @endif
                </nav>

                <!-- User & Notifications -->
                <div class="flex items-center space-x-3">
                    @if(auth()->user()->isParent())
                        @php
                            $unreadCount = \App\Models\Notification::where('user_id', auth()->id())->whereNull('read_at')->count();
                        @endphp
                        <a href="{{ route('parent.notifications.index') }}" class="relative p-2 text-emerald-100 hover:text-white rounded-full hover:bg-emerald-800 transition">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                            </svg>
                            @if($unreadCount > 0)
                                <span class="absolute top-1 right-1 bg-amber-500 text-emerald-950 font-extrabold text-xs w-5 h-5 rounded-full flex items-center justify-center animate-pulse">
                                    {{ $unreadCount }}
                                </span>
                            @endif
                        </a>
                    @endif

                    <div class="flex items-center space-x-2 pl-2 border-l border-emerald-800">
                        <div class="text-right hidden sm:block">
                            <div class="text-sm font-bold text-white">{{ auth()->user()->name }}</div>
                            <div class="text-xs text-amber-300 capitalize">Role: {{ auth()->user()->role === 'admin' ? 'Admin Pesantren' : 'Wali Santri' }}</div>
                        </div>

                        <form action="{{ route('logout') }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="p-2 text-emerald-200 hover:text-rose-300 hover:bg-emerald-800 rounded-lg transition" title="Keluar">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>
                @endauth
            </div>
        </div>

        <!-- Mobile Bottom Nav bar for quick touch on phones -->
        @auth
        <div class="md:hidden bg-emerald-950 border-t border-emerald-800 px-4 py-2 flex justify-around items-center text-xs text-emerald-100">
            @if(auth()->user()->isAdmin())
                <a href="{{ route('admin.dashboard') }}" class="flex flex-col items-center {{ request()->routeIs('admin.dashboard') ? 'text-amber-400 font-bold' : '' }}">
                    <span>📊</span>
                    <span>Dashboard</span>
                </a>
                <a href="{{ route('admin.students.index') }}" class="flex flex-col items-center {{ request()->routeIs('admin.students.*') ? 'text-amber-400 font-bold' : '' }}">
                    <span>👨‍🎓</span>
                    <span>Santri</span>
                </a>
                <a href="{{ route('admin.withdrawals.create') }}" class="flex flex-col items-center text-amber-400 font-bold">
                    <span>💸</span>
                    <span>Keluar Uang</span>
                </a>
                <a href="{{ route('admin.manual_payments.index') }}" class="flex flex-col items-center {{ request()->routeIs('admin.manual_payments.*') ? 'text-amber-400 font-bold' : '' }}">
                    <span>📥</span>
                    <span>Verifikasi</span>
                </a>
                <a href="{{ route('admin.transactions.index') }}" class="flex flex-col items-center {{ request()->routeIs('admin.transactions.*') ? 'text-amber-400 font-bold' : '' }}">
                    <span>📑</span>
                    <span>Riwayat</span>
                </a>
            @else
                <a href="{{ route('parent.dashboard') }}" class="flex flex-col items-center {{ request()->routeIs('parent.dashboard') ? 'text-amber-400 font-bold' : '' }}">
                    <span>🏠</span>
                    <span>Beranda</span>
                </a>
                <a href="{{ route('parent.topup.create') }}" class="flex flex-col items-center text-amber-400 font-bold">
                    <span>💰</span>
                    <span>Kirim Uang</span>
                </a>
                <a href="{{ route('parent.transactions.index') }}" class="flex flex-col items-center {{ request()->routeIs('parent.transactions.*') ? 'text-amber-400 font-bold' : '' }}">
                    <span>📜</span>
                    <span>Riwayat</span>
                </a>
                <a href="{{ route('parent.notifications.index') }}" class="flex flex-col items-center {{ request()->routeIs('parent.notifications.*') ? 'text-amber-400 font-bold' : '' }}">
                    <span>🔔</span>
                    <span>Notifikasi</span>
                </a>
            @endif
        </div>
        @endauth
    </header>

    <!-- Global Alert Notifications -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full no-print">
        @if(session('success'))
            <div class="p-4 mb-4 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-800 flex items-center justify-between shadow-sm">
                <div class="flex items-center space-x-3">
                    <span class="text-emerald-600 text-xl">✅</span>
                    <span class="font-medium text-sm">{{ session('success') }}</span>
                </div>
                <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-800 font-bold text-lg">&times;</button>
            </div>
        @endif

        @if(session('error'))
            <div class="p-4 mb-4 rounded-xl bg-rose-50 border border-rose-300 text-rose-800 flex items-center justify-between shadow-sm">
                <div class="flex items-center space-x-3">
                    <span class="text-rose-600 text-xl">⚠️</span>
                    <span class="font-medium text-sm">{{ session('error') }}</span>
                </div>
                <button onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-800 font-bold text-lg">&times;</button>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 mb-4 rounded-xl bg-rose-50 border border-rose-300 text-rose-800 shadow-sm">
                <div class="flex items-center space-x-2 font-bold mb-1">
                    <span>⚠️</span>
                    <span>Terdapat beberapa kendala input:</span>
                </div>
                <ul class="list-disc list-inside text-xs space-y-1 pl-2">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    <!-- Main Content Container -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-slate-900 text-slate-400 py-6 mt-12 no-print border-t border-slate-800">
        <div class="max-w-7xl mx-auto px-4 text-center text-xs space-y-2">
            <p class="font-semibold text-slate-300">Aplikasi Keuangan Uang Saku Santri &copy; {{ date('Y') }} Pesantren E-Saku</p>
            <p class="text-slate-500">Transparan, Amanah, dan Berkah untuk Wali Santri & Pesantren.</p>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>

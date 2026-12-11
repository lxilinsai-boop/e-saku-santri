@extends('layouts.app')

@section('title', 'Notifikasi Transaksi')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
                <span>🔔</span> Notifikasi Uang Saku
            </h1>
            <p class="text-xs text-slate-500 mt-1">Pemberitahuan otomatis saat ada uang masuk & uang keluar santri.</p>
        </div>

        <form action="{{ route('parent.notifications.read_all') }}" method="POST">
            @csrf
            <button type="submit" class="px-3 py-1.5 bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold rounded-lg transition">
                Tandai Semua Dibaca
            </button>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        @if($notifications->isEmpty())
            <div class="p-8 text-center text-slate-500 text-xs">
                Belum ada notifikasi transaksi.
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($notifications as $notif)
                    <div class="p-4 sm:p-5 flex items-start justify-between gap-4 {{ $notif->read_at ? 'bg-white' : 'bg-amber-50/50' }} hover:bg-slate-50 transition">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-sm text-slate-900">{{ $notif->title }}</span>
                                @if(!$notif->read_at)
                                    <span class="px-2 py-0.5 bg-amber-500 text-emerald-950 text-[10px] font-extrabold rounded-full">BARU</span>
                                @endif
                            </div>
                            <p class="text-xs text-slate-600 leading-relaxed">{{ $notif->body }}</p>
                            <span class="text-[10px] font-mono text-slate-400 block pt-1">
                                {{ $notif->created_at->diffForHumans() }} ({{ $notif->created_at->format('d/m/Y H:i') }})
                            </span>
                        </div>

                        <div class="flex items-center space-x-2 shrink-0">
                            @if($notif->transaction)
                                <a href="{{ route('parent.transactions.receipt', $notif->transaction->ref) }}" class="px-3 py-1.5 bg-emerald-800 hover:bg-emerald-900 text-amber-300 text-xs font-bold rounded-lg shadow-sm">
                                    Buka Bukti &rarr;
                                </a>
                            @endif

                            @if(!$notif->read_at)
                                <form action="{{ route('parent.notifications.read', $notif->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="p-1.5 text-slate-400 hover:text-slate-600 rounded-lg hover:bg-slate-100" title="Tandai dibaca">
                                        ✓
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="p-4 border-t border-slate-100">
                {{ $notifications->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

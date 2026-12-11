@extends('layouts.app')

@section('title', 'Dashboard Wali Santri')

@section('content')
<div class="space-y-6">
    <!-- Welcome Banner -->
    <div class="bg-gradient-to-r from-emerald-900 via-emerald-800 to-emerald-950 rounded-2xl p-6 text-white shadow-xl relative overflow-hidden">
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <span class="inline-block px-3 py-1 bg-amber-500 text-emerald-950 font-extrabold text-xs rounded-full mb-2 shadow-sm">
                    Wali Santri Active
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Assalamu'alaikum, {{ auth()->user()->name }}</h1>
                <p class="text-sm text-emerald-100 mt-1">Pantau sisa saldo uang saku anak Anda kapan saja dengan transparan dan amanah.</p>
            </div>
            
            <div class="bg-white/10 backdrop-blur-md rounded-xl p-4 border border-white/20 text-center min-w-[200px]">
                <span class="text-xs text-amber-300 font-bold block uppercase tracking-wider">Total Saldo Semua Anak</span>
                <span class="text-2xl font-black text-white tabular-nums">Rp {{ number_format($totalBalance, 0, ',', '.') }}</span>
            </div>
        </div>
    </div>

    <!-- Children Cards Section -->
    <div>
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-extrabold text-slate-800 flex items-center gap-2">
                <span>🎓</span> Daftar Anak Terdaftar ({{ $students->count() }})
            </h2>
            <a href="{{ route('parent.topup.create') }}" class="px-4 py-2 bg-amber-500 hover:bg-amber-400 text-emerald-950 font-bold text-xs rounded-xl shadow transition flex items-center gap-1">
                <span>💰</span> Kirim Uang Saku
            </a>
        </div>

        @if($students->isEmpty())
            <div class="bg-white rounded-2xl p-8 text-center border border-dashed border-slate-300">
                <div class="w-16 h-16 bg-slate-100 rounded-full flex items-center justify-center text-3xl mx-auto mb-3 text-slate-400">
                    👨‍🎓
                </div>
                <h3 class="text-base font-bold text-slate-700">Belum Ada Santri Terhubung</h3>
                <p class="text-xs text-slate-500 mt-1 max-w-md mx-auto">Akun Anda belum dihubungkan dengan data santri oleh Admin Pesantren. Silakan hubungi pengurus pesantren dengan menyebutkan email/no HP Anda.</p>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach($students as $student)
                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm hover:shadow-md transition overflow-hidden flex flex-col justify-between">
                        <div class="p-5">
                            <div class="flex items-start justify-between">
                                <div>
                                    <span class="inline-block px-2.5 py-0.5 bg-emerald-100 text-emerald-800 text-[11px] font-bold rounded-md mb-1">
                                        NIS: {{ $student->nis }}
                                    </span>
                                    <h3 class="text-lg font-bold text-slate-900">{{ $student->name }}</h3>
                                    <p class="text-xs text-slate-500 flex items-center gap-1 mt-0.5">
                                        <span>🏠</span> {{ $student->room }}
                                    </p>
                                </div>
                                <div class="w-10 h-10 rounded-full bg-emerald-100 text-emerald-800 flex items-center justify-center text-xl font-bold">
                                    {{ substr($student->name, 0, 1) }}
                                </div>
                            </div>

                            <div class="mt-4 pt-4 border-t border-slate-100 flex items-center justify-between">
                                <div>
                                    <span class="text-[11px] font-semibold text-slate-500 block uppercase">Sisa Saldo</span>
                                    <span class="text-xl font-black text-emerald-700 tabular-nums">
                                        Rp {{ number_format($student->balance, 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="bg-slate-50 px-5 py-3 border-t border-slate-100 flex items-center justify-between gap-2">
                            <a href="{{ route('parent.transactions.index', ['student_id' => $student->id]) }}" class="text-xs font-bold text-slate-600 hover:text-emerald-700">
                                Lihat Riwayat &rarr;
                            </a>
                            <a href="{{ route('parent.topup.create', ['student_id' => $student->id]) }}" class="px-3 py-1.5 bg-emerald-800 hover:bg-emerald-900 text-amber-300 text-xs font-bold rounded-lg shadow-sm">
                                + Kirim Uang
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Recent Activity Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <h2 class="text-base font-extrabold text-slate-800 flex items-center gap-2">
                <span>📋</span> Riwayat Transaksi Terbaru
            </h2>
            <a href="{{ route('parent.transactions.index') }}" class="text-xs font-bold text-emerald-700 hover:underline">
                Lihat Semua Transaksi &rarr;
            </a>
        </div>

        @if($recentTransactions->isEmpty())
            <div class="p-8 text-center text-slate-500 text-xs">
                Belum ada catatan transaksi uang saku.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-100 font-bold">
                        <tr>
                            <th class="py-3 px-4">Tanggal & Jam</th>
                            <th class="py-3 px-4">Santri</th>
                            <th class="py-3 px-4">Jenis & Catatan</th>
                            <th class="py-3 px-4 text-right">Jumlah</th>
                            <th class="py-3 px-4 text-right">Saldo Setelahnya</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-center">Bukti</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @foreach($recentTransactions as $trx)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3 px-4 font-mono text-slate-600">
                                    {{ $trx->created_at->format('d/m/Y H:i') }}
                                </td>
                                <td class="py-3 px-4 font-bold text-slate-800">
                                    {{ $trx->student->name }}
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-bold text-slate-800">
                                        {{ $trx->type === 'topup' ? 'Uang Masuk (Top-Up)' : 'Uang Keluar' }}
                                    </div>
                                    <div class="text-[11px] text-slate-500">{{ $trx->note ?: '-' }}</div>
                                </td>
                                <td class="py-3 px-4 text-right font-bold tabular-nums {{ $trx->type === 'topup' ? 'text-emerald-600' : 'text-rose-600' }}">
                                    {{ $trx->formatted_amount }}
                                </td>
                                <td class="py-3 px-4 text-right font-semibold tabular-nums text-slate-700">
                                    {{ $trx->formatted_balance_after }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if($trx->status === 'success')
                                        <span class="px-2.5 py-1 bg-emerald-100 text-emerald-800 text-[10px] font-bold rounded-full">Berhasil</span>
                                    @elseif($trx->status === 'pending')
                                        <span class="px-2.5 py-1 bg-amber-100 text-amber-800 text-[10px] font-bold rounded-full">Menunggu</span>
                                    @else
                                        <span class="px-2.5 py-1 bg-rose-100 text-rose-800 text-[10px] font-bold rounded-full">Gagal</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if($trx->status === 'pending' && $trx->type === 'topup')
                                        <a href="{{ route('parent.topup.show', $trx->ref) }}" class="px-2.5 py-1 bg-amber-500 text-emerald-950 font-bold rounded text-[10px] hover:bg-amber-400">
                                            Bayar
                                        </a>
                                    @else
                                        <a href="{{ route('parent.transactions.receipt', $trx->ref) }}" class="text-emerald-700 font-bold hover:underline text-xs">
                                            📄 Bukti
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection

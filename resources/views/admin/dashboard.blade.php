@extends('layouts.app')

@section('title', 'Dashboard Admin Pesantren')

@section('content')
<div class="space-y-6">
    <!-- Header Banner -->
    <div class="bg-gradient-to-r from-emerald-950 via-emerald-900 to-emerald-800 rounded-2xl p-6 text-white shadow-xl flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <span class="inline-block px-3 py-1 bg-amber-500 text-emerald-950 font-extrabold text-xs rounded-full mb-2">
                Panel Admin Pesantren
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Assalamu'alaikum, Ustadz/Admin {{ auth()->user()->name }}</h1>
            <p class="text-xs text-emerald-200 mt-1">Kelola saldo santri, verifikasi uang masuk, dan catat pengeluaran santri secara efisien.</p>
        </div>

        <a href="{{ route('admin.withdrawals.create') }}" class="px-5 py-3 bg-amber-500 hover:bg-amber-400 text-emerald-950 font-black text-xs rounded-xl shadow-lg transition flex items-center justify-center gap-2 self-start md:self-center">
            <span class="text-base">💸</span> KELUARKAN UANG SANTRI
        </a>
    </div>

    <!-- Alert Pending Manual Payments -->
    @if($pendingManualPayments > 0)
        <div class="p-4 bg-amber-50 border border-amber-300 rounded-2xl flex items-center justify-between text-amber-900 shadow-sm">
            <div class="flex items-center space-x-3">
                <span class="text-2xl">📥</span>
                <div>
                    <h3 class="font-extrabold text-sm">Ada {{ $pendingManualPayments }} Pengajuan Top-Up Transfer Manual Menunggu Verifikasi!</h3>
                    <p class="text-xs text-amber-800">Wali santri telah mengunggah bukti transfer yang perlu diperiksa dan disetujui.</p>
                </div>
            </div>
            <a href="{{ route('admin.manual_payments.index') }}" class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs rounded-xl shadow shrink-0">
                Verifikasi Sekarang &rarr;
            </a>
        </div>
    @endif

    <!-- KPI Metric Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <span class="text-xs text-slate-500 font-bold uppercase block">Total Uang Titipan Santri</span>
            <span class="text-2xl font-black text-emerald-800 tabular-nums block mt-1">
                Rp {{ number_format($totalBalance, 0, ',', '.') }}
            </span>
            <span class="text-[11px] text-slate-400 mt-1 block">Dari {{ $totalStudents }} santri aktif</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <span class="text-xs text-slate-500 font-bold uppercase block">Uang Masuk Hari Ini</span>
            <span class="text-2xl font-black text-emerald-600 tabular-nums block mt-1">
                +Rp {{ number_format($todayTopup, 0, ',', '.') }}
            </span>
            <span class="text-[11px] text-slate-400 mt-1 block">Top-up berhasil disetor</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <span class="text-xs text-slate-500 font-bold uppercase block">Uang Keluar Hari Ini</span>
            <span class="text-2xl font-black text-rose-600 tabular-nums block mt-1">
                -Rp {{ number_format($todayWithdraw, 0, ',', '.') }}
            </span>
            <span class="text-[11px] text-slate-400 mt-1 block">Dikeluarkan oleh admin</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <span class="text-xs text-slate-500 font-bold uppercase block">Total Santri Terdaftar</span>
            <span class="text-2xl font-black text-slate-900 block mt-1">
                {{ $totalStudents }} Santri
            </span>
            <a href="{{ route('admin.students.index') }}" class="text-[11px] text-emerald-700 font-bold hover:underline mt-1 block">
                Kelola Santri &rarr;
            </a>
        </div>
    </div>

    <!-- Quick Action & Student Balances Summary -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Student Balance List -->
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <h2 class="text-base font-extrabold text-slate-800 flex items-center gap-2">
                    <span>👨‍🎓</span> Saldo Santri
                </h2>
                <div class="flex items-center gap-2">
                    <div class="relative w-full sm:w-64">
                        <input type="text" id="dashboard_student_search" placeholder="🔍 Cari santri / NIS / kamar..." 
                            class="w-full pl-8 pr-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold focus:ring-2 focus:ring-emerald-600 focus:outline-none shadow-sm transition">
                    </div>
                    <a href="{{ route('admin.students.index') }}" class="text-xs font-bold text-emerald-700 hover:underline whitespace-nowrap">
                        Semua Santri &rarr;
                    </a>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm" id="dashboard_student_table">
                    <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-100 font-bold">
                        <tr>
                            <th class="py-3 px-4">Santri & NIS</th>
                            <th class="py-3 px-4">Asrama</th>
                            <th class="py-3 px-4">Wali Santri</th>
                            <th class="py-3 px-4 text-right">Saldo Saat Ini</th>
                            <th class="py-3 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @foreach($students as $st)
                            <tr class="hover:bg-slate-50 transition">
                                <td class="py-3 px-4">
                                    <div class="font-bold text-slate-900">{{ $st->name }}</div>
                                    <div class="text-[10px] text-slate-400 font-mono">NIS: {{ $st->nis }}</div>
                                </td>
                                <td class="py-3 px-4 text-slate-600">🏠 {{ $st->room }}</td>
                                <td class="py-3 px-4">
                                    @if($st->parent)
                                        <div class="font-semibold text-slate-800">{{ $st->parent->name }}</div>
                                        <div class="text-[10px] text-slate-500">{{ $st->parent->phone ?? $st->parent_phone ?? '-' }}</div>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-bold text-[10px]">
                                            ⏳ Menunggu Wali
                                        </span>
                                        <div class="text-[10px] text-slate-500 mt-0.5">{{ $st->parent_phone ?? '-' }}</div>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right font-black text-emerald-700 tabular-nums text-sm">
                                    Rp {{ number_format($st->balance, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <a href="{{ route('admin.withdrawals.create', ['student_id' => $st->id]) }}" class="px-2.5 py-1 bg-amber-500 hover:bg-amber-400 text-emerald-950 font-bold rounded text-[11px] shadow-sm whitespace-nowrap">
                                        - Tarik Uang
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Activity Feed -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
            <h2 class="text-base font-extrabold text-slate-800 flex items-center gap-2">
                <span>📑</span> Log Transaksi Terbaru
            </h2>

            <div class="space-y-3 text-xs">
                @foreach($recentTransactions as $trx)
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 flex items-start justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-1">
                                <span class="font-bold text-slate-900">{{ $trx->student->name }}</span>
                                <span class="text-[10px] px-1.5 py-0.5 rounded font-bold uppercase {{ $trx->type === 'topup' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                    {{ $trx->type }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5">{{ $trx->note }}</p>
                            <span class="text-[10px] font-mono text-slate-400 block mt-1">{{ $trx->created_at->format('d/m H:i') }}</span>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="font-black tabular-nums block {{ $trx->type === 'topup' ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ $trx->formatted_amount }}
                            </span>
                            <a href="{{ route('admin.transactions.receipt', $trx->ref) }}" class="text-[10px] font-bold text-emerald-700 hover:underline">
                                Bukti &rarr;
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.getElementById('dashboard_student_search')?.addEventListener('input', function(e) {
        const query = e.target.value.toLowerCase().trim();
        const rows = document.querySelectorAll('#dashboard_student_table tbody tr');
        rows.forEach(row => {
            const text = row.innerText.toLowerCase();
            row.style.display = text.includes(query) ? '' : 'none';
        });
    });
</script>
@endpush
@endsection

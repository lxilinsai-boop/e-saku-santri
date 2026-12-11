@extends('layouts.app')

@section('title', 'Riwayat Transaksi Santri')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
                <span>📜</span> Riwayat Transaksi Santri
            </h1>
            <p class="text-xs text-slate-500 mt-1">Daftar lengkap uang masuk & uang keluar anak-anak Anda.</p>
        </div>
        <a href="{{ route('parent.topup.create') }}" class="px-4 py-2.5 bg-amber-500 hover:bg-amber-400 text-emerald-950 font-bold text-xs rounded-xl shadow transition self-start">
            + Kirim Uang Saku
        </a>
    </div>

    <!-- Filter Card -->
    <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
        <form action="{{ route('parent.transactions.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-3">
            <div>
                <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Anak</label>
                <select name="student_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs font-semibold">
                    <option value="">Semua Anak</option>
                    @foreach($students as $st)
                        <option value="{{ $st->id }}" {{ request('student_id') == $st->id ? 'selected' : '' }}>{{ $st->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Jenis Transaksi</label>
                <select name="type" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs font-semibold">
                    <option value="">Semua Jenis</option>
                    <option value="topup" {{ request('type') == 'topup' ? 'selected' : '' }}>Uang Masuk (+)</option>
                    <option value="withdraw" {{ request('type') == 'withdraw' ? 'selected' : '' }}>Uang Keluar (-)</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Status</label>
                <select name="status" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs font-semibold">
                    <option value="">Semua Status</option>
                    <option value="success" {{ request('status') == 'success' ? 'selected' : '' }}>Berhasil</option>
                    <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Menunggu</option>
                    <option value="failed" {{ request('status') == 'failed' ? 'selected' : '' }}>Gagal</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Tanggal Mulai</label>
                <input type="date" name="start_date" value="{{ request('start_date') }}" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs">
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 py-2 bg-emerald-800 hover:bg-emerald-900 text-white font-bold text-xs rounded-lg shadow">
                    Filter
                </button>
                <a href="{{ route('parent.transactions.index') }}" class="px-3 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold text-xs rounded-lg">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        @if($transactions->isEmpty())
            <div class="p-8 text-center text-slate-500 text-xs">
                Tidak ada data transaksi yang sesuai filter.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-100 font-bold">
                        <tr>
                            <th class="py-3.5 px-4">Tanggal & Ref</th>
                            <th class="py-3.5 px-4">Santri</th>
                            <th class="py-3.5 px-4">Keterangan / Keperluan</th>
                            <th class="py-3.5 px-4 text-right">Jumlah</th>
                            <th class="py-3.5 px-4 text-right">Saldo Sisa</th>
                            <th class="py-3.5 px-4 text-center">Status</th>
                            <th class="py-3.5 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @foreach($transactions as $trx)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-4">
                                    <div class="font-mono text-slate-700 font-bold">{{ $trx->created_at->format('d/m/Y H:i') }}</div>
                                    <div class="text-[10px] text-slate-400 font-mono">{{ $trx->ref }}</div>
                                </td>
                                <td class="py-3.5 px-4 font-bold text-slate-900">
                                    {{ $trx->student->name }}
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-slate-800">
                                        {{ $trx->type === 'topup' ? 'Uang Masuk (' . $trx->method . ')' : 'Uang Keluar (' . $trx->method . ')' }}
                                    </div>
                                    <div class="text-[11px] text-slate-500">{{ $trx->note ?: '-' }}</div>
                                </td>
                                <td class="py-3.5 px-4 text-right font-black tabular-nums {{ $trx->type === 'topup' ? 'text-emerald-600' : 'text-rose-600' }}">
                                    {{ $trx->formatted_amount }}
                                </td>
                                <td class="py-3.5 px-4 text-right font-bold tabular-nums text-slate-700">
                                    {{ $trx->formatted_balance_after }}
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    @if($trx->status === 'success')
                                        <span class="px-2.5 py-1 bg-emerald-100 text-emerald-800 text-[10px] font-bold rounded-full">Berhasil</span>
                                    @elseif($trx->status === 'pending')
                                        <span class="px-2.5 py-1 bg-amber-100 text-amber-800 text-[10px] font-bold rounded-full">Menunggu</span>
                                    @else
                                        <span class="px-2.5 py-1 bg-rose-100 text-rose-800 text-[10px] font-bold rounded-full">Gagal</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <a href="{{ route('parent.transactions.receipt', $trx->ref) }}" class="px-3 py-1.5 bg-slate-100 hover:bg-emerald-100 hover:text-emerald-900 font-bold rounded-lg text-slate-700 transition">
                                        📄 Bukti
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-t border-slate-100">
                {{ $transactions->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

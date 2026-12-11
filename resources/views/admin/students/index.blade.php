@extends('layouts.app')

@section('title', 'Kelola Data Santri')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
                <span>👨‍🎓</span> Kelola Data Santri
            </h1>
            <p class="text-xs text-slate-500 mt-1">Daftar santri aktif beserta sisa saldo dan wali yang terhubung.</p>
        </div>
        <a href="{{ route('admin.students.create') }}" class="px-4 py-2.5 bg-emerald-800 hover:bg-emerald-900 text-amber-300 font-extrabold text-xs rounded-xl shadow transition self-start">
            + Tambah Santri Baru
        </a>
    </div>

    <!-- Search Card -->
    <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
        <form action="{{ route('admin.students.index') }}" method="GET" class="flex gap-2">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama santri, NIS, atau asrama..." 
                class="flex-1 px-4 py-2 rounded-xl border border-slate-300 text-xs font-medium focus:ring-2 focus:ring-emerald-600">
            <button type="submit" class="px-5 py-2 bg-emerald-800 text-amber-300 font-bold text-xs rounded-xl shadow">
                Cari
            </button>
            @if(request('search'))
                <a href="{{ route('admin.students.index') }}" class="px-3 py-2 bg-slate-200 text-slate-700 font-bold text-xs rounded-xl">
                    Reset
                </a>
            @endif
        </form>
    </div>

    <!-- Students Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-100 font-bold">
                    <tr>
                        <th class="py-3.5 px-4">Nama & NIS</th>
                        <th class="py-3.5 px-4">Asrama / Kamar</th>
                        <th class="py-3.5 px-4">Wali Santri (Parent)</th>
                        <th class="py-3.5 px-4 text-right">Sisa Saldo</th>
                        <th class="py-3.5 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($students as $st)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="py-3.5 px-4">
                                <div class="font-extrabold text-slate-900 text-sm">{{ $st->name }}</div>
                                <div class="text-[11px] text-slate-500 font-mono">NIS: {{ $st->nis }}</div>
                            </td>
                            <td class="py-3.5 px-4 font-medium text-slate-700">
                                🏠 {{ $st->room }}
                            </td>
                            <td class="py-3.5 px-4">
                                @if($st->parent)
                                    <div class="font-bold text-slate-800">{{ $st->parent->name }}</div>
                                    <div class="text-[11px] text-slate-500">📱 {{ $st->parent->phone ?? $st->parent_phone ?? '-' }}</div>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-amber-100 text-amber-800 font-bold text-[10px]">
                                        ⏳ Menunggu Wali Mendaftar
                                    </span>
                                    <div class="text-[11px] text-slate-500 mt-0.5">📱 {{ $st->parent_phone ?? '-' }}</div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right font-black text-emerald-800 text-sm tabular-nums">
                                Rp {{ number_format($st->balance, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4 text-center space-x-1">
                                <a href="{{ route('admin.withdrawals.create', ['student_id' => $st->id]) }}" class="px-2.5 py-1 bg-amber-500 hover:bg-amber-400 text-emerald-950 font-bold rounded text-[11px] shadow-sm">
                                    - Keluar Uang
                                </a>
                                <a href="{{ route('admin.students.edit', $st->id) }}" class="px-2.5 py-1 bg-slate-200 hover:bg-slate-300 text-slate-800 font-bold rounded text-[11px]">
                                    Edit
                                </a>
                                <form action="{{ route('admin.students.destroy', $st->id) }}" method="POST" class="inline" onsubmit="return confirm('Yakin menghapus data santri {{ $st->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 bg-rose-100 hover:bg-rose-200 text-rose-800 font-bold rounded text-[11px]">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-500">Belum ada data santri.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-100">
            {{ $students->links() }}
        </div>
    </div>
</div>
@endsection

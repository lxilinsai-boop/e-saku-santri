@extends('layouts.app')

@section('title', 'Bukti Pengeluaran Uang - ' . $transaction->ref)

@section('content')
<div class="max-w-xl mx-auto my-4 sm:my-8">
    <div class="no-print mb-4 flex items-center justify-between">
        <a href="{{ route('admin.transactions.index') }}" class="text-xs font-bold text-slate-600 hover:text-slate-900">
            &larr; Kembali ke Laporan
        </a>
        <div class="flex items-center space-x-2">
            <button onclick="window.print()" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs rounded-xl shadow">
                🖨️ Cetak / Simpan PDF
            </button>
            @if(isset($waData['url']))
                <a href="{{ $waData['url'] }}" target="_blank" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs rounded-xl shadow flex items-center gap-1.5 animate-bounce">
                    <span>📱</span> Kirim via WhatsApp
                </a>
            @endif
        </div>
    </div>

    <!-- Official Printable Invoice / Receipt Box -->
    <div class="bg-white rounded-2xl shadow-xl border border-slate-200 p-6 sm:p-8 space-y-6 relative overflow-hidden">
        <!-- Stamp watermark -->
        <div class="absolute -right-6 -bottom-6 w-40 h-40 rounded-full border-4 border-emerald-900/10 flex items-center justify-center font-arabic text-4xl text-emerald-900/20 rotate-12 pointer-events-none select-none">
            Pesantren
        </div>

        <!-- Receipt Header -->
        <div class="border-b border-slate-200 pb-6 text-center space-y-1">
            <div class="w-12 h-12 bg-amber-500 rounded-xl flex items-center justify-center text-2xl mx-auto mb-2 shadow-inner">
                🕌
            </div>
            <h1 class="text-xl font-extrabold text-emerald-950 uppercase tracking-wider">PESANTREN E-SAKU DIGITAL</h1>
            <p class="text-xs text-slate-500">Bukti Resmi Transaksi Titipan Uang Saku Santri</p>
            <div class="pt-2">
                <span class="inline-block px-3 py-1 bg-emerald-100 text-emerald-900 font-mono font-extrabold text-xs rounded-full">
                    NO. REF: {{ $transaction->ref }}
                </span>
            </div>
        </div>

        <!-- Key Metadata Grid -->
        <div class="grid grid-cols-2 gap-4 text-xs">
            <div>
                <span class="text-slate-400 font-semibold block uppercase">Waktu Transaksi</span>
                <span class="font-bold text-slate-800">{{ $transaction->created_at->format('d F Y, H:i') }} WIB</span>
            </div>
            <div>
                <span class="text-slate-400 font-semibold block uppercase">Jenis Transaksi</span>
                <span class="font-extrabold {{ $transaction->type === 'topup' ? 'text-emerald-700' : 'text-rose-700' }}">
                    {{ $transaction->type === 'topup' ? 'UANG MASUK (+)' : 'UANG KELUAR (-)' }}
                </span>
            </div>
            <div>
                <span class="text-slate-400 font-semibold block uppercase">Santri</span>
                <span class="font-extrabold text-slate-900 text-sm block">{{ $transaction->student->name }}</span>
                <span class="text-slate-500">NIS: {{ $transaction->student->nis }} ({{ $transaction->student->room }})</span>
            </div>
            <div>
                <span class="text-slate-400 font-semibold block uppercase">Wali Santri</span>
                <span class="font-bold text-slate-800 block">{{ $transaction->student->parent?->name ?? 'Belum Terhubung' }}</span>
                <span class="text-slate-500">{{ $transaction->student->parent?->phone ?? $transaction->student->parent_phone ?? '-' }}</span>
            </div>
        </div>

        <!-- Note & Purpose Box -->
        <div class="p-4 bg-slate-50 rounded-xl border border-slate-200 text-xs">
            <span class="text-slate-500 font-bold block uppercase mb-1">Keperluan Pengeluaran:</span>
            <p class="font-bold text-slate-900 text-sm">{{ $transaction->note ?: '-' }}</p>
            @if($transaction->user)
                <p class="text-[11px] text-slate-500 mt-2">Dikeluarkan / Diproses Oleh Admin: <strong>{{ $transaction->user->name }}</strong></p>
            @endif
        </div>

        <!-- Amounts Breakdown -->
        <div class="border-t border-b border-slate-200 py-4 space-y-2 text-xs">
            <div class="flex justify-between items-center">
                <span class="text-slate-600 font-semibold">Penyerahan Uang:</span>
                <span class="font-bold text-slate-900">{{ $transaction->method }}</span>
            </div>
            <div class="flex justify-between items-center text-sm">
                <span class="text-slate-800 font-extrabold">Nominal Pengeluaran:</span>
                <span class="font-black text-rose-700 text-base tabular-nums">
                    {{ $transaction->formatted_amount }}
                </span>
            </div>
            <div class="flex justify-between items-center pt-2 border-t border-slate-100">
                <span class="text-slate-600 font-bold">Sisa Saldo Santri Terbaru:</span>
                <span class="font-black text-slate-900 text-base tabular-nums">
                    {{ $transaction->formatted_balance_after }}
                </span>
            </div>
        </div>

        <!-- WhatsApp Quick Send Banner (Admin Only View) -->
        @if(isset($waData['url']))
            <div class="no-print p-4 bg-emerald-50 rounded-xl border border-emerald-300 flex items-center justify-between text-xs">
                <div>
                    <span class="font-extrabold text-emerald-950 block">Kirimkan Bukti ini ke Wali Santri via WhatsApp?</span>
                    <span class="text-slate-600 text-[11px]">Teks bukti otomatis terisi & rapi untuk nomor {{ $waData['phone'] }}.</span>
                </div>
                <a href="{{ $waData['url'] }}" target="_blank" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold rounded-xl shadow shrink-0">
                    Buka WhatsApp &rarr;
                </a>
            </div>
        @endif

        <!-- Footer Signatures -->
        <div class="pt-4 grid grid-cols-2 gap-4 text-center text-[11px] text-slate-500">
            <div class="flex flex-col justify-between items-center min-h-[124px]">
                <p>Wali Santri / Penerima,</p>
                <p class="font-bold text-slate-800 border-t border-slate-300 pt-1 inline-block px-4">
                    {{ $transaction->student->parent?->name ?? 'Belum Terhubung' }}
                </p>
            </div>
            <div class="flex flex-col justify-between items-center min-h-[124px]">
                <p>Admin Pengurus Pesantren,</p>
                <div class="my-1 flex items-center justify-center h-20">
                    @if($transaction->status === 'success')
                        <img src="{{ asset('images/stamp-approved.svg') }}" alt="APPROVED" class="h-20 w-auto object-contain select-none opacity-90">
                    @elseif($transaction->status === 'pending')
                        <img src="{{ asset('images/stamp-pending.svg') }}" alt="PENDING" class="h-14 w-auto object-contain select-none opacity-90">
                    @else
                        <img src="{{ asset('images/stamp-rejected.svg') }}" alt="DITOLAK" class="h-14 w-auto object-contain select-none opacity-90">
                    @endif
                </div>
                <p class="font-bold text-slate-800 border-t border-slate-300 pt-1 inline-block px-4">
                    {{ $transaction->user ? $transaction->user->name : 'Admin Pesantren' }}
                </p>
            </div>
        </div>
    </div>
</div>
@endsection

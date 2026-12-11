@extends('layouts.app')

@section('title', 'Verifikasi Pembayaran Manual')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
            <span>📥</span> Verifikasi Top-Up Transfer Manual
        </h1>
        <p class="text-xs text-slate-500 mt-1">Periksa unggahan bukti transfer dari wali santri dan setujui untuk menambahkan saldo santri.</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        @if($pendingPayments->isEmpty())
            <div class="p-12 text-center text-slate-500">
                <div class="w-16 h-16 bg-slate-100 rounded-full flex items-center justify-center text-3xl mx-auto mb-3 text-slate-400">
                    ✨
                </div>
                <h3 class="text-sm font-bold text-slate-700">Tidak Ada Antrean Verifikasi</h3>
                <p class="text-xs text-slate-400 mt-1">Semua bukti transfer manual telah diproses.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-100 font-bold">
                        <tr>
                            <th class="py-3.5 px-4">Tanggal & Ref</th>
                            <th class="py-3.5 px-4">Santri</th>
                            <th class="py-3.5 px-4">Wali Santri</th>
                            <th class="py-3.5 px-4 text-right">Nominal Top-Up</th>
                            <th class="py-3.5 px-4 text-center">Bukti Transfer</th>
                            <th class="py-3.5 px-4 text-center">Aksi Verifikasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @foreach($pendingPayments as $trx)
                            <tr class="hover:bg-slate-50 transition">
                                <td class="py-4 px-4">
                                    <div class="font-mono text-slate-700 font-bold">{{ $trx->created_at->format('d/m/Y H:i') }}</div>
                                    <div class="text-[10px] text-slate-400 font-mono">{{ $trx->ref }}</div>
                                </td>
                                <td class="py-4 px-4">
                                    <div class="font-extrabold text-slate-900 text-sm">{{ $trx->student->name }}</div>
                                    <div class="text-[11px] text-slate-500">NIS: {{ $trx->student->nis }}</div>
                                </td>
                                <td class="py-4 px-4">
                                    <div class="font-bold text-slate-800">{{ $trx->student->parent?->name ?? 'Belum Terhubung' }}</div>
                                    <div class="text-[11px] text-slate-500">📱 {{ $trx->student->parent?->phone ?? $trx->student->parent_phone ?? '-' }}</div>
                                </td>
                                <td class="py-4 px-4 text-right font-black text-emerald-800 text-base tabular-nums">
                                    Rp {{ number_format($trx->amount, 0, ',', '.') }}
                                </td>
                                <td class="py-4 px-4 text-center">
                                    @if($trx->proof_image)
                                        @php
                                            $proofUrl = str_starts_with($trx->proof_image, 'data:')
                                                ? $trx->proof_image
                                                : asset('storage/' . $trx->proof_image);
                                        @endphp
                                        <button type="button" onclick="showProofModal(this.dataset.src)" data-src="{{ $proofUrl }}" class="px-3 py-1.5 bg-emerald-100 text-emerald-800 hover:bg-emerald-200 font-bold rounded-lg text-xs inline-flex items-center gap-1">
                                            🔍 Buka Foto Bukti
                                        </button>
                                    @else
                                        <span class="text-amber-700 font-semibold italic text-[11px]">Belum diunggah</span>
                                    @endif
                                </td>
                                <td class="py-4 px-4 text-center space-x-1">
                                    <form action="{{ route('admin.manual_payments.approve', $trx->ref) }}" method="POST" class="inline" onsubmit="return confirm('Setujui pembayaran dan tambahkan saldo Rp {{ number_format($trx->amount, 0, ',', '.') }} ke {{ $trx->student->name }}?')">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 bg-emerald-800 hover:bg-emerald-900 text-amber-300 font-extrabold rounded-lg text-xs shadow-sm">
                                            ✓ SETUJUI
                                        </button>
                                    </form>

                                    <button onclick="showRejectModal('{{ $trx->ref }}', '{{ $trx->student->name }}')" class="px-3 py-1.5 bg-rose-100 hover:bg-rose-200 text-rose-800 font-bold rounded-lg text-xs">
                                        ✕ TOLAK
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-t border-slate-100">
                {{ $pendingPayments->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Modal Reject Reason -->
<div id="reject-modal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-2xl">
        <h3 class="text-base font-extrabold text-slate-900">Tolak Pembayaran Manual</h3>
        <p id="reject-desc" class="text-xs text-slate-600"></p>

        <form id="reject-form" method="POST" action="">
            @csrf
            <div>
                <label for="reason" class="block text-xs font-bold text-slate-700 uppercase mb-1">Alasan Penolakan</label>
                <textarea name="reason" id="reason" rows="3" required class="w-full p-3 rounded-xl border border-slate-300 text-xs font-semibold focus:ring-2 focus:ring-rose-500" placeholder="Contoh: Bukti transfer tidak terbaca / nominal tidak sesuai"></textarea>
            </div>

            <div class="flex justify-end space-x-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeRejectModal()" class="px-4 py-2 bg-slate-200 text-slate-700 font-bold text-xs rounded-xl">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 bg-rose-700 hover:bg-rose-800 text-white font-bold text-xs rounded-xl shadow">
                    Tolak Transaksi
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Lihat Foto Bukti -->
<div id="proof-modal" onclick="closeProofModal()" class="fixed inset-0 bg-slate-900/75 backdrop-blur-sm z-50 hidden items-center justify-center p-4">
    <div onclick="event.stopPropagation()" class="bg-white rounded-2xl max-w-lg w-full p-4 space-y-3 shadow-2xl">
        <div class="flex items-center justify-between">
            <h3 class="text-sm font-extrabold text-slate-900">Foto Bukti Transfer</h3>
            <button type="button" onclick="closeProofModal()" class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 rounded-lg text-xs font-bold text-slate-600">✕ Tutup</button>
        </div>
        <img id="proof-modal-img" src="" alt="Bukti Transfer" class="max-h-[75vh] w-full object-contain rounded-xl border border-slate-200">
    </div>
</div>

@push('scripts')
<script>
    function showProofModal(src) {
        document.getElementById('proof-modal-img').src = src;
        document.getElementById('proof-modal').classList.remove('hidden');
        document.getElementById('proof-modal').classList.add('flex');
    }

    function closeProofModal() {
        document.getElementById('proof-modal').classList.add('hidden');
        document.getElementById('proof-modal').classList.remove('flex');
    }

    function showRejectModal(ref, studentName) {
        document.getElementById('reject-form').action = '/admin/manual-payments/' + ref + '/reject';
        document.getElementById('reject-desc').innerText = 'Anda akan menolak transaksi top-up untuk santri ' + studentName + '.';
        document.getElementById('reject-modal').classList.remove('hidden');
        document.getElementById('reject-modal').classList.add('flex');
    }

    function closeRejectModal() {
        document.getElementById('reject-modal').classList.add('hidden');
        document.getElementById('reject-modal').classList.remove('flex');
    }
</script>
@endpush
@endsection

@extends('layouts.app')

@section('title', 'Instruksi Pembayaran')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="bg-white rounded-2xl shadow-xl border border-slate-200 overflow-hidden">
        <!-- Status Header Banner -->
        <div class="px-6 py-6 text-white text-center {{ $transaction->status === 'success' ? 'bg-emerald-900' : ($transaction->status === 'pending' ? 'bg-slate-900' : 'bg-rose-900') }}">
            <span class="inline-block px-3 py-1 bg-amber-500 text-emerald-950 font-extrabold text-xs rounded-full mb-2">
                REF: {{ $transaction->ref }}
            </span>
            <h1 class="text-2xl font-extrabold">
                @if($transaction->status === 'success')
                    Pembayaran Berhasil!
                @elseif($transaction->status === 'pending')
                    Menunggu Pembayaran
                @else
                    Pembayaran Gagal / Kedaluwarsa
                @endif
            </h1>
            <p class="text-xs text-slate-300 mt-1">Uang Saku Santri: <strong class="text-white">{{ $transaction->student->name }}</strong></p>
        </div>

        <div class="p-6 space-y-6">
            <!-- Amount Card -->
            <div class="bg-slate-50 p-4 rounded-xl border border-slate-200 text-center">
                <span class="text-xs text-slate-500 font-semibold block uppercase">Total yang Harus Dibayar</span>
                <span class="text-3xl font-black text-emerald-700 tabular-nums">
                    Rp {{ number_format($transaction->amount, 0, ',', '.') }}
                </span>
                @if($transaction->status === 'pending')
                    <div class="mt-2 text-xs text-amber-700 font-bold bg-amber-100/80 inline-block px-3 py-1 rounded-full">
                        ⏱️ Batas waktu pembayaran: {{ $transaction->payment?->expires_at ? $transaction->payment->expires_at->format('d M Y, H:i') : '24 Jam' }}
                    </div>
                @endif
            </div>

            @if($transaction->status === 'pending')
                <!-- Instructions based on method -->
                @if($transaction->method === 'QRIS')
                    <div class="text-center space-y-3 p-4 bg-emerald-50 rounded-2xl border border-emerald-200">
                        <span class="text-xs font-bold text-emerald-900 block uppercase">Scan Kode QRIS Di Bawah Ini</span>
                        
                        <!-- Simulated QR Code graphic -->
                        <div class="w-56 h-56 bg-white p-3 rounded-2xl shadow-md border border-slate-200 mx-auto flex flex-col items-center justify-center relative group">
                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data={{ urlencode($transaction->payment?->payment_code ?? $transaction->ref) }}" alt="QRIS Code" class="w-full h-full object-contain">
                        </div>

                        <p class="text-xs text-emerald-800 font-medium max-w-sm mx-auto">
                            Buka aplikasi e-wallet (GoPay, OVO, Dana, ShopeePay) atau mobile banking Anda, pilih menu Scan QRIS, lalu arahkan ke gambar di atas.
                        </p>
                    </div>

                @elseif($transaction->method === 'Transfer')
                    <div class="p-5 bg-slate-50 rounded-2xl border border-slate-200 space-y-3">
                        <span class="text-xs font-bold text-slate-700 block uppercase">Nomor Virtual Account / Rekening</span>
                        <div class="flex items-center justify-between bg-white p-4 rounded-xl border border-slate-300">
                            <div>
                                <span class="text-xs text-slate-400 block font-semibold">Bank Virtual Account</span>
                                <span class="text-xl font-mono font-bold text-slate-900 tracking-wider">
                                    {{ $transaction->payment?->payment_code ?? '8839' . rand(10000000, 99999999) }}
                                </span>
                            </div>
                            <button onclick="navigator.clipboard.writeText('{{ $transaction->payment?->payment_code }}'); alert('Nomor VA disalin!')" 
                                class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-lg border border-slate-300">
                                Salin
                            </button>
                        </div>
                    </div>

                @elseif($transaction->method === 'Manual Transfer')
                    @php
                        $paymentTarget = $transaction->payment?->payment_code ?? config('services.payment.manual_bank_account', 'DANA 085174259743 a.n. Pengurus E-Saku');
                    @endphp
                    <div class="p-5 bg-amber-50 rounded-2xl border border-amber-200 space-y-4 text-xs text-amber-950">
                        <div>
                            <span class="font-extrabold text-sm block mb-1">Transfer ke Rekening / E-Wallet Resmi:</span>
                            <div class="bg-white p-3.5 rounded-xl border border-amber-300 text-emerald-900 flex items-center justify-between gap-3 shadow-sm">
                                <div class="font-mono font-bold text-sm">
                                    {{ $paymentTarget }}
                                </div>
                                <button type="button" onclick="navigator.clipboard.writeText('085174259743'); alert('Nomor DANA (085174259743) berhasil disalin!')" 
                                    class="shrink-0 px-3 py-1.5 bg-emerald-800 hover:bg-emerald-900 text-amber-300 font-extrabold rounded-lg text-xs shadow-sm transition">
                                    📋 Salin Nomor
                                </button>
                            </div>
                            <p class="text-[11px] text-amber-800 mt-2">
                                💡 Silakan transfer nominal pas (<strong>Rp {{ number_format($transaction->amount, 0, ',', '.') }}</strong>) ke nomor DANA di atas, lalu foto/screenshot bukti pembayarannya dan unggah di bawah ini.
                            </p>
                        </div>

                        <!-- Form Upload Proof -->
                        <form action="{{ route('parent.topup.upload_proof', $transaction->ref) }}" method="POST" enctype="multipart/form-data" class="space-y-3 pt-3 border-t border-amber-200">
                            @csrf
                            <label class="block font-bold text-slate-800">Unggah Bukti Transfer (Foto/Screenshot):</label>
                            
                            @if($transaction->proof_image)
                                @php
                                    $proofUrl = str_starts_with($transaction->proof_image, 'data:')
                                        ? $transaction->proof_image
                                        : asset('storage/' . $transaction->proof_image);
                                @endphp
                                <div class="p-3 bg-white rounded-xl border border-emerald-300 space-y-2">
                                    <div class="flex items-center justify-between">
                                        <span class="text-emerald-800 font-bold">✓ Bukti Transfer Telah Diunggah</span>
                                        @if(!str_starts_with($transaction->proof_image, 'data:'))
                                            <a href="{{ $proofUrl }}" target="_blank" class="text-emerald-700 font-bold underline">Lihat Foto</a>
                                        @endif
                                    </div>
                                    <img src="{{ $proofUrl }}" alt="Bukti Transfer" class="max-h-56 rounded-lg border border-slate-200 mx-auto object-contain">
                                </div>
                                <p class="text-[11px] text-amber-800">Mohon menunggu Admin Pesantren memverifikasi kelayakan transaksi ini.</p>
                            @else
                                <input type="file" name="proof_image" accept="image/*" required class="block w-full text-xs text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-800 file:text-amber-300 hover:file:bg-emerald-900 cursor-pointer">
                                <button type="submit" class="w-full py-2.5 bg-emerald-800 hover:bg-emerald-900 text-amber-300 font-bold rounded-xl shadow">
                                    Unggah Bukti Transfer &rarr;
                                </button>
                            @endif
                        </form>
                    </div>
                @endif

                <!-- Sandbox Simulation Box -->
                @if($gatewayDriver === 'mock' || env('PAYMENT_GATEWAY_DRIVER') === 'mock')
                    <div class="p-4 bg-emerald-50 rounded-xl border border-emerald-300 text-center space-y-2">
                        <span class="text-xs font-bold text-emerald-950 block">🧪 Sandbox Payment Simulator</span>
                        <p class="text-[11px] text-emerald-800">Karena ini dalam mode Sandbox Uji Coba, Anda dapat mengklik tombol di bawah ini untuk mensimulasikan pembayaran yang berhasil disetor via webhook.</p>
                        <button onclick="simulatePayment('{{ $transaction->ref }}')" id="sim-btn" class="px-5 py-2.5 bg-emerald-800 hover:bg-emerald-900 text-amber-300 text-xs font-extrabold rounded-xl shadow transition">
                            ⚡ Klik Simulasi Bayar Sekarang (Sandbox)
                        </button>
                    </div>
                @endif
            @else
                <div class="p-4 bg-emerald-50 rounded-xl border border-emerald-300 text-emerald-900 text-xs font-medium text-center">
                    Saldo santri <strong class="font-bold">{{ $transaction->student->name }}</strong> telah bertambah sebesar <strong>Rp {{ number_format($transaction->amount, 0, ',', '.') }}</strong>!
                </div>
            @endif

            <div class="flex items-center justify-between pt-4 border-t border-slate-100">
                <a href="{{ route('parent.dashboard') }}" class="text-xs font-bold text-slate-500 hover:text-slate-800">
                    &larr; Kembali ke Dashboard
                </a>
                <a href="{{ route('parent.transactions.receipt', $transaction->ref) }}" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white font-bold rounded-xl text-xs">
                    📄 Lihat Bukti Transaksi
                </a>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function simulatePayment(ref) {
        const btn = document.getElementById('sim-btn');
        if (btn) {
            btn.disabled = true;
            btn.innerText = 'Memproses Simulasi Webhook...';
        }

        fetch('{{ route("webhooks.mock-trigger") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ ref: ref })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                alert('✅ ' + data.message);
                window.location.reload();
            } else {
                alert('❌ Error: ' + (data.message || 'Gagal mensimulasikan'));
                if (btn) btn.disabled = false;
            }
        })
        .catch(err => {
            alert('Error: ' + err.message);
            if (btn) btn.disabled = false;
        });
    }
</script>
@endpush
@endsection

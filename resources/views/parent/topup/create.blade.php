@extends('layouts.app')

@section('title', 'Kirim Uang (Top-Up)')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="bg-emerald-900 px-6 py-6 text-white">
            <h1 class="text-xl font-extrabold flex items-center gap-2">
                <span>💰</span> Kirim Uang Saku Santri
            </h1>
            <p class="text-xs text-amber-200 mt-1">Pilih santri, masukkan nominal, dan pilih metode pembayaran resmi.</p>
        </div>

        <form action="{{ route('parent.topup.store') }}" method="POST" class="p-6 space-y-6">
            @csrf

            <!-- Select Student -->
            <div>
                <label for="student_search_input" class="block text-xs font-bold text-slate-700 uppercase mb-2">
                    Pilih Anak (Santri)
                </label>

                <!-- Searchable Select Wrapper -->
                <div class="relative" id="student-select-container">
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                            </svg>
                        </div>
                        <input type="text" id="student_search_input" 
                            placeholder="🔍 Cari nama anak atau NIS santri..." 
                            autocomplete="off"
                            class="w-full pl-10 pr-10 py-3 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-600 focus:border-emerald-600 text-sm font-semibold bg-white shadow-sm transition">
                        
                        <button type="button" id="clear_search_btn" class="hidden absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-700 transition" title="Hapus Pencarian">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>

                    <!-- Hidden actual select for HTML form submit -->
                    <select name="student_id" id="student_id" required class="sr-only" tabindex="-1">
                        @foreach($students as $student)
                            <option value="{{ $student->id }}" 
                                data-name="{{ $student->name }}"
                                data-balance="{{ $student->balance }}" 
                                data-formatted-balance="Rp {{ number_format($student->balance, 0, ',', '.') }}"
                                data-nis="{{ $student->nis }}"
                                data-room="{{ $student->room }}"
                                {{ $selectedStudentId == $student->id ? 'selected' : '' }}>
                                {{ $student->name }} (NIS: {{ $student->nis }} - {{ $student->room }}) - Saldo: Rp {{ number_format($student->balance, 0, ',', '.') }}
                            </option>
                        @endforeach
                    </select>

                    <div id="student_dropdown" class="hidden absolute z-50 left-0 right-0 mt-1 max-h-60 overflow-y-auto bg-white rounded-xl shadow-2xl border border-slate-200 divide-y divide-slate-100">
                        <!-- Options generated dynamically -->
                    </div>
                </div>
            </div>

            <!-- Amount Input & Quick Chips -->
            <div>
                <label for="amount" class="block text-xs font-bold text-slate-700 uppercase mb-2">Nominal Pengiriman (Rp)</label>
                <div class="relative">
                    <span class="absolute left-4 top-3.5 text-slate-400 font-bold text-base">Rp</span>
                    <input type="number" name="amount" id="amount" value="{{ old('amount', 50000) }}" min="10000" max="5000000" step="5000" required
                        class="w-full pl-12 pr-4 py-3.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-600 text-lg font-bold tabular-nums">
                </div>
                <p class="text-[11px] text-slate-500 mt-1">Batas transaksi: Minimal Rp 10.000, Maksimal Rp 5.000.000 per transaksi.</p>

                <!-- Quick Nominal Select Buttons -->
                <div class="flex flex-wrap gap-2 mt-3">
                    <button type="button" onclick="setAmount(20000)" class="px-3 py-1.5 bg-slate-100 hover:bg-emerald-100 hover:text-emerald-800 text-slate-700 text-xs font-bold rounded-lg border border-slate-200">
                        Rp 20.000
                    </button>
                    <button type="button" onclick="setAmount(50000)" class="px-3 py-1.5 bg-slate-100 hover:bg-emerald-100 hover:text-emerald-800 text-slate-700 text-xs font-bold rounded-lg border border-slate-200">
                        Rp 50.000
                    </button>
                    <button type="button" onclick="setAmount(100000)" class="px-3 py-1.5 bg-slate-100 hover:bg-emerald-100 hover:text-emerald-800 text-slate-700 text-xs font-bold rounded-lg border border-slate-200">
                        Rp 100.000
                    </button>
                    <button type="button" onclick="setAmount(250000)" class="px-3 py-1.5 bg-slate-100 hover:bg-emerald-100 hover:text-emerald-800 text-slate-700 text-xs font-bold rounded-lg border border-slate-200">
                        Rp 250.000
                    </button>
                    <button type="button" onclick="setAmount(500000)" class="px-3 py-1.5 bg-slate-100 hover:bg-emerald-100 hover:text-emerald-800 text-slate-700 text-xs font-bold rounded-lg border border-slate-200">
                        Rp 500.000
                    </button>
                </div>
            </div>

            <!-- Payment Method Selection -->
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-2">Metode Pembayaran</label>

                @if($gatewayDriver === 'manual')
                    <div class="p-4 bg-amber-50 rounded-xl border border-amber-300 text-amber-900 text-xs">
                        <span class="font-bold block text-sm mb-1">🏦 Mode Transfer Manual / E-Wallet Aktif</span>
                        Transfer langsung ke akun resmi (<strong>{{ config('services.payment.manual_bank_account', 'DANA 085174259743 a.n. Pengurus E-Saku') }}</strong>) lalu unggah bukti transfer untuk diverifikasi oleh Admin.
                        <input type="hidden" name="method" value="Manual Transfer">
                    </div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <label class="relative flex items-start p-4 rounded-xl border-2 cursor-pointer border-slate-200 hover:border-emerald-600 transition group">
                            <input type="radio" name="method" value="QRIS" checked class="mt-1 text-emerald-600 focus:ring-emerald-600">
                            <div class="ml-3">
                                <span class="font-bold text-sm text-slate-900 block flex items-center gap-1">
                                    <span>📱</span> QRIS (Instant)
                                </span>
                                <span class="text-xs text-slate-500">Scan QR via GoPay, OVO, Dana, ShopeePay, BCA, Mandiri, dll.</span>
                            </div>
                        </label>

                        <label class="relative flex items-start p-4 rounded-xl border-2 cursor-pointer border-slate-200 hover:border-emerald-600 transition group">
                            <input type="radio" name="method" value="Transfer" class="mt-1 text-emerald-600 focus:ring-emerald-600">
                            <div class="ml-3">
                                <span class="font-bold text-sm text-slate-900 block flex items-center gap-1">
                                    <span>🏦</span> Virtual Account / Bank
                                </span>
                                <span class="text-xs text-slate-500">Nomor Rekening Virtual BSI, BCA, Mandiri, BRI, Permata.</span>
                            </div>
                        </label>
                    </div>
                @endif
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                <a href="{{ route('parent.dashboard') }}" class="text-xs font-bold text-slate-500 hover:text-slate-800">
                    &larr; Batal & Kembali
                </a>
                <button type="submit" class="px-6 py-3 bg-emerald-800 hover:bg-emerald-900 text-amber-300 font-extrabold rounded-xl shadow-md text-sm">
                    PROSES PEMBAYARAN &rarr;
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    let studentData = [];

    function setAmount(val) {
        document.getElementById('amount').value = val;
    }

    function initStudentSearch() {
        const select = document.getElementById('student_id');
        const input = document.getElementById('student_search_input');
        const dropdown = document.getElementById('student_dropdown');
        const clearBtn = document.getElementById('clear_search_btn');
        const container = document.getElementById('student-select-container');

        if (!select || !input || !dropdown) return;

        studentData = Array.from(select.options).map(opt => ({
            id: opt.value,
            name: opt.getAttribute('data-name') || opt.text,
            nis: opt.getAttribute('data-nis') || '',
            room: opt.getAttribute('data-room') || '',
            balanceFormatted: opt.getAttribute('data-formatted-balance') || '',
            selected: opt.selected
        }));

        const selectedStudent = studentData.find(s => s.selected);
        if (selectedStudent) {
            input.value = `${selectedStudent.name} (NIS: ${selectedStudent.nis} - ${selectedStudent.room})`;
            if (clearBtn) clearBtn.classList.remove('hidden');
        }

        input.addEventListener('focus', () => {
            renderDropdown(input.value);
            dropdown.classList.remove('hidden');
        });

        input.addEventListener('input', () => {
            if (clearBtn) {
                if (input.value.length > 0) {
                    clearBtn.classList.remove('hidden');
                } else {
                    clearBtn.classList.add('hidden');
                }
            }
            renderDropdown(input.value);
            dropdown.classList.remove('hidden');
        });

        if (clearBtn) {
            clearBtn.addEventListener('click', () => {
                input.value = '';
                clearBtn.classList.add('hidden');
                renderDropdown('');
                input.focus();
            });
        }

        document.addEventListener('click', (e) => {
            if (!container.contains(e.target)) {
                dropdown.classList.add('hidden');
            }
        });
    }

    function renderDropdown(query) {
        const dropdown = document.getElementById('student_dropdown');
        const q = query.toLowerCase().trim();

        const filtered = studentData.filter(s => 
            s.name.toLowerCase().includes(q) ||
            s.nis.toLowerCase().includes(q) ||
            s.room.toLowerCase().includes(q)
        );

        if (filtered.length === 0) {
            dropdown.innerHTML = `
                <div class="p-3 text-center text-xs text-slate-500 font-medium">
                    🔍 Santri "${escapeHtml(query)}" tidak ditemukan.
                </div>
            `;
            return;
        }

        dropdown.innerHTML = filtered.map(st => `
            <div class="student-option-item p-3 hover:bg-emerald-50 cursor-pointer transition flex items-center justify-between group ${st.selected ? 'bg-emerald-50 font-bold' : ''}"
                 data-id="${st.id}">
                <div>
                    <span class="text-sm font-extrabold text-slate-900 group-hover:text-emerald-900 block">${escapeHtml(st.name)}</span>
                    <span class="text-xs text-slate-500">NIS: ${escapeHtml(st.nis)} | Kamar: ${escapeHtml(st.room)}</span>
                </div>
                <div class="text-right">
                    <span class="text-xs font-black text-emerald-800 tabular-nums block">${escapeHtml(st.balanceFormatted)}</span>
                </div>
            </div>
        `).join('');

        dropdown.querySelectorAll('.student-option-item').forEach(item => {
            item.addEventListener('click', () => {
                const id = item.getAttribute('data-id');
                const select = document.getElementById('student_id');
                const input = document.getElementById('student_search_input');
                const clearBtn = document.getElementById('clear_search_btn');

                select.value = id;
                studentData.forEach(s => s.selected = (s.id == id));

                const selected = studentData.find(s => s.id == id);
                if (selected) {
                    input.value = `${selected.name} (NIS: ${selected.nis} - ${selected.room})`;
                    if (clearBtn) clearBtn.classList.remove('hidden');
                }
                dropdown.classList.add('hidden');
            });
        });
    }

    function escapeHtml(str) {
        return (str || '').replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");
    }

    document.addEventListener('DOMContentLoaded', () => {
        initStudentSearch();
    });
</script>
@endpush
@endsection

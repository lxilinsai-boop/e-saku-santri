@extends('layouts.app')

@section('title', 'Mengeluarkan Uang Santri')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="bg-white rounded-2xl shadow-xl border border-slate-200 overflow-hidden">
        <!-- Header Banner -->
        <div class="bg-emerald-950 px-6 py-6 text-white">
            <h1 class="text-xl font-extrabold flex items-center gap-2 text-amber-300">
                <span>💸</span> Pengeluaran Uang Santri
            </h1>
            <p class="text-xs text-slate-300 mt-1">Form pencatatan pengambilan uang oleh santri (Saldo akan langsung berkurang & bukti dikirim ke Wali).</p>
        </div>

        <form action="{{ route('admin.withdrawals.store') }}" method="POST" class="p-6 space-y-6">
            @csrf

            <!-- Student Selection & Live Balance Display -->
            <div>
                <label for="student_search_input" class="block text-xs font-bold text-slate-700 uppercase mb-2">
                    Pilih Santri yang Meminta Uang
                </label>

                <!-- Searchable Select Wrapper -->
                <div class="relative" id="student-select-container">
                    <!-- Search Input Box -->
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                            </svg>
                        </div>
                        <input type="text" id="student_search_input" 
                            placeholder="🔍 Cari nama, NIS, kamar, atau wali santri..." 
                            autocomplete="off"
                            class="w-full pl-10 pr-10 py-3 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-600 focus:border-emerald-600 text-sm font-semibold bg-white shadow-sm transition">
                        
                        <!-- Clear Search Button -->
                        <button type="button" id="clear_search_btn" class="hidden absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-700 transition" title="Hapus Pencarian">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>

                    <!-- Hidden actual select for HTML form submit -->
                    <select name="student_id" id="student_id" onchange="updateLiveBalance()" required class="sr-only" tabindex="-1">
                        @foreach($students as $st)
                            <option value="{{ $st->id }}" 
                                data-name="{{ $st->name }}"
                                data-balance="{{ $st->balance }}" 
                                data-formatted-balance="Rp {{ number_format($st->balance, 0, ',', '.') }}"
                                data-nis="{{ $st->nis }}"
                                data-room="{{ $st->room }}"
                                data-parent="{{ $st->parent?->name ?? 'Menunggu Wali (' . ($st->parent_phone ?? '-') . ')' }}"
                                {{ $selectedStudentId == $st->id ? 'selected' : '' }}>
                                {{ $st->name }} (NIS: {{ $st->nis }} - {{ $st->room }}) - Saldo: Rp {{ number_format($st->balance, 0, ',', '.') }}
                            </option>
                        @endforeach
                    </select>

                    <!-- Custom Dropdown Results List -->
                    <div id="student_dropdown" class="hidden absolute z-50 left-0 right-0 mt-1 max-h-72 overflow-y-auto bg-white rounded-xl shadow-2xl border border-slate-200 divide-y divide-slate-100">
                        <!-- JS renders filtered list here -->
                    </div>
                </div>

                <!-- Live Balance Box -->
                <div class="mt-3 p-4 bg-emerald-50 rounded-xl border border-emerald-200 flex items-center justify-between shadow-sm">
                    <div>
                        <span class="text-xs text-emerald-800 font-bold block uppercase">Sisa Saldo Real-Time Santri:</span>
                        <span id="live-balance" class="text-2xl font-black text-emerald-900 tabular-nums">
                            {{ $selectedStudent ? 'Rp ' . number_format($selectedStudent->balance, 0, ',', '.') : 'Rp 0' }}
                        </span>
                    </div>
                    <div class="text-right text-xs text-slate-600">
                        <span id="live-parent" class="font-bold block text-slate-800">Wali: {{ $selectedStudent?->parent?->name ?? '-' }}</span>
                        <span id="live-room">{{ $selectedStudent?->room ?? '-' }}</span>
                    </div>
                </div>
            </div>

            <!-- Amount & Nominal Chips -->
            <div>
                <label for="amount" class="block text-xs font-bold text-slate-700 uppercase mb-2">Nominal Pengeluaran (Rp)</label>
                <div class="relative">
                    <span class="absolute left-4 top-3.5 text-slate-400 font-bold text-base">Rp</span>
                    <input type="number" name="amount" id="amount" value="{{ old('amount', 50000) }}" min="1000" step="1000" required
                        class="w-full pl-12 pr-4 py-3.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-600 text-lg font-bold tabular-nums">
                </div>
                <p class="text-[11px] text-slate-500 mt-1">Nominal minimal pengeluaran: Rp 1.000. Saldo santri tidak boleh minus.</p>

                <!-- Quick Amount Buttons -->
                <div class="flex flex-wrap gap-2 mt-3">
                    <button type="button" onclick="setAmount(10000)" class="px-3 py-1.5 bg-slate-100 hover:bg-emerald-100 text-slate-700 text-xs font-bold rounded-lg border border-slate-200">
                        Rp 10.000
                    </button>
                    <button type="button" onclick="setAmount(20000)" class="px-3 py-1.5 bg-slate-100 hover:bg-emerald-100 text-slate-700 text-xs font-bold rounded-lg border border-slate-200">
                        Rp 20.000
                    </button>
                    <button type="button" onclick="setAmount(50000)" class="px-3 py-1.5 bg-slate-100 hover:bg-emerald-100 text-slate-700 text-xs font-bold rounded-lg border border-slate-200">
                        Rp 50.000
                    </button>
                    <button type="button" onclick="setAmount(100000)" class="px-3 py-1.5 bg-slate-100 hover:bg-emerald-100 text-slate-700 text-xs font-bold rounded-lg border border-slate-200">
                        Rp 100.000
                    </button>
                </div>
            </div>

            <!-- Required Note & Purpose -->
            <div>
                <label for="note" class="block text-xs font-bold text-slate-700 uppercase mb-2">Keperluan Pengeluaran (Wajib)</label>
                <input type="text" name="note" id="note" value="{{ old('note') }}" required
                    class="w-full px-4 py-3 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-600 text-sm font-semibold"
                    placeholder="Contoh: Beli Kitab, Jajan TPA, Laundry, Potong Rambut">
                <p class="text-[11px] text-slate-500 mt-1">Keperluan ini akan tercetak pada bukti dan dikirimkan ke pesan WhatsApp Wali Santri.</p>

                <!-- Quick Purpose Chips -->
                <div class="flex flex-wrap gap-2 mt-3">
                    <button type="button" onclick="setNote('Beli Buku & Alat Tulis')" class="px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-900 text-xs font-bold rounded-lg border border-amber-200">
                        📚 Beli Buku / Kitab
                    </button>
                    <button type="button" onclick="setNote('Uang Jajan Harian')" class="px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-900 text-xs font-bold rounded-lg border border-amber-200">
                        🍱 Jajan Harian
                    </button>
                    <button type="button" onclick="setNote('Biaya Laundry Pakaian')" class="px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-900 text-xs font-bold rounded-lg border border-amber-200">
                        🧺 Laundry
                    </button>
                    <button type="button" onclick="setNote('Potong Rambut')" class="px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-900 text-xs font-bold rounded-lg border border-amber-200">
                        ✂️ Potong Rambut
                    </button>
                    <button type="button" onclick="setNote('Kebutuhan Mandi & Diri')" class="px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-900 text-xs font-bold rounded-lg border border-amber-200">
                        🧼 Kebutuhan Diri
                    </button>
                </div>
            </div>

            <!-- Method Selection -->
            <div>
                <label for="method" class="block text-xs font-bold text-slate-700 uppercase mb-1">Penyerahan Uang</label>
                <select name="method" id="method" required class="w-full px-4 py-3 rounded-xl border border-slate-300 text-sm font-semibold">
                    <option value="Tunai" selected>Tunai (Diserahkan Langsung oleh Admin)</option>
                    <option value="Transfer">Transfer Bank / E-Wallet</option>
                </select>
            </div>

            <!-- Action Buttons -->
            <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                <a href="{{ route('admin.dashboard') }}" class="text-xs font-bold text-slate-500 hover:text-slate-800">
                    &larr; Batal & Kembali
                </a>
                <button type="submit" class="px-6 py-3.5 bg-amber-500 hover:bg-amber-400 text-emerald-950 font-black rounded-xl shadow-lg transition text-sm tracking-wide">
                    PROSES PENGELUARAN UANG &rarr;
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    let studentData = [];
    let activeIndex = -1;

    function updateLiveBalance() {
        const select = document.getElementById('student_id');
        const selectedOption = select.options[select.selectedIndex];
        
        if (selectedOption) {
            document.getElementById('live-balance').innerText = selectedOption.getAttribute('data-formatted-balance');
            document.getElementById('live-parent').innerText = 'Wali: ' + selectedOption.getAttribute('data-parent');
            document.getElementById('live-room').innerText = selectedOption.getAttribute('data-room');
        }
    }

    function initStudentSearch() {
        const select = document.getElementById('student_id');
        const input = document.getElementById('student_search_input');
        const dropdown = document.getElementById('student_dropdown');
        const clearBtn = document.getElementById('clear_search_btn');
        const container = document.getElementById('student-select-container');

        if (!select || !input || !dropdown) return;

        // Collect student details from original options
        studentData = Array.from(select.options).map(opt => ({
            id: opt.value,
            name: opt.getAttribute('data-name') || opt.text,
            nis: opt.getAttribute('data-nis') || '',
            room: opt.getAttribute('data-room') || '',
            parent: opt.getAttribute('data-parent') || '',
            balanceFormatted: opt.getAttribute('data-formatted-balance') || '',
            selected: opt.selected
        }));

        // Initial setup for input text if preselected
        const selectedStudent = studentData.find(s => s.selected);
        if (selectedStudent) {
            input.value = `${selectedStudent.name} (NIS: ${selectedStudent.nis} - ${selectedStudent.room})`;
            if (clearBtn) clearBtn.classList.remove('hidden');
        }

        // Focus event
        input.addEventListener('focus', () => {
            renderDropdown(input.value);
            dropdown.classList.remove('hidden');
        });

        // Typing event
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

        // Clear button click
        if (clearBtn) {
            clearBtn.addEventListener('click', () => {
                input.value = '';
                clearBtn.classList.add('hidden');
                renderDropdown('');
                input.focus();
            });
        }

        // Keyboard navigation
        input.addEventListener('keydown', (e) => {
            const items = dropdown.querySelectorAll('.student-option-item');
            if (!items.length) return;

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                activeIndex = (activeIndex + 1) % items.length;
                updateActiveHighlight(items);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                activeIndex = (activeIndex - 1 + items.length) % items.length;
                updateActiveHighlight(items);
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (activeIndex >= 0 && activeIndex < items.length) {
                    items[activeIndex].click();
                } else if (items.length > 0) {
                    items[0].click();
                }
            } else if (e.key === 'Escape') {
                dropdown.classList.add('hidden');
            }
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', (e) => {
            if (!container.contains(e.target)) {
                dropdown.classList.add('hidden');
            }
        });

        updateLiveBalance();
    }

    function renderDropdown(query) {
        const dropdown = document.getElementById('student_dropdown');
        const q = query.toLowerCase().trim();
        activeIndex = -1;

        // Filter students by name, NIS, room, or parent
        const filtered = studentData.filter(s => 
            s.name.toLowerCase().includes(q) ||
            s.nis.toLowerCase().includes(q) ||
            s.room.toLowerCase().includes(q) ||
            s.parent.toLowerCase().includes(q)
        );

        if (filtered.length === 0) {
            dropdown.innerHTML = `
                <div class="p-4 text-center text-xs text-slate-500 font-medium">
                    🔍 Santri dengan kata kunci "<span class="font-bold text-slate-700">${escapeHtml(query)}</span>" tidak ditemukan.
                </div>
            `;
            return;
        }

        dropdown.innerHTML = filtered.map((st, idx) => `
            <div class="student-option-item p-3 hover:bg-emerald-50 cursor-pointer transition flex items-center justify-between group ${st.selected ? 'bg-emerald-50/80 font-bold' : ''}"
                 data-id="${st.id}" data-index="${idx}">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-extrabold text-slate-900 group-hover:text-emerald-900">${escapeHtml(st.name)}</span>
                        <span class="px-2 py-0.5 bg-slate-100 text-slate-600 text-[10px] font-mono font-bold rounded">NIS: ${escapeHtml(st.nis)}</span>
                        <span class="px-2 py-0.5 bg-amber-100 text-amber-900 text-[10px] font-bold rounded">🏠 ${escapeHtml(st.room)}</span>
                    </div>
                    <div class="text-xs text-slate-500 mt-0.5">
                        Wali: <span class="font-medium text-slate-700">${escapeHtml(st.parent)}</span>
                    </div>
                </div>
                <div class="text-right">
                    <span class="text-xs font-black text-emerald-800 tabular-nums block">${escapeHtml(st.balanceFormatted)}</span>
                    <span class="text-[10px] text-slate-400">Saldo Santri</span>
                </div>
            </div>
        `).join('');

        // Bind click events to rendered options
        dropdown.querySelectorAll('.student-option-item').forEach(item => {
            item.addEventListener('click', () => {
                const id = item.getAttribute('data-id');
                selectStudent(id);
                dropdown.classList.add('hidden');
            });
        });
    }

    function updateActiveHighlight(items) {
        items.forEach((item, idx) => {
            if (idx === activeIndex) {
                item.classList.add('bg-emerald-100', 'ring-1', 'ring-emerald-500');
                item.scrollIntoView({ block: 'nearest' });
            } else {
                item.classList.remove('bg-emerald-100', 'ring-1', 'ring-emerald-500');
            }
        });
    }

    function selectStudent(id) {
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

        updateLiveBalance();
    }

    function escapeHtml(str) {
        return (str || '').replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");
    }

    function setAmount(val) {
        document.getElementById('amount').value = val;
    }

    function setNote(val) {
        document.getElementById('note').value = val;
    }

    document.addEventListener('DOMContentLoaded', () => {
        initStudentSearch();
    });
</script>
@endpush
@endsection

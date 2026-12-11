@extends('layouts.app')

@section('title', 'Tambah Santri Baru')

@section('content')
<div class="max-w-xl mx-auto">
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="bg-emerald-900 px-6 py-6 text-white">
            <h1 class="text-xl font-extrabold flex items-center gap-2">
                <span>➕</span> Tambah Santri Baru
            </h1>
            <p class="text-xs text-amber-200 mt-1">Masukkan identitas santri dan pilih wali yang terhubung.</p>
        </div>

        <form action="{{ route('admin.students.store') }}" method="POST" id="student_form" class="p-6 space-y-4">
            @csrf

            <!-- Auto-link by Parent Phone -->
            <div class="p-4 bg-emerald-50/70 rounded-xl border border-emerald-200 space-y-2">
                <label for="parent_phone" class="block text-xs font-bold text-emerald-950 uppercase">
                    📱 No. HP / WhatsApp Orang Tua (Hubungkan Otomatis)
                </label>
                <input type="text" name="parent_phone" id="parent_phone" value="{{ old('parent_phone') }}"
                    class="w-full px-4 py-3 rounded-xl border border-emerald-300 focus:ring-2 focus:ring-emerald-600 text-sm font-mono bg-white shadow-sm"
                    placeholder="Contoh: 081234567890">
                <p class="text-[11px] text-emerald-800">
                    Cukup masukkan No. HP orang tua. Jika akun wali sudah ada akan <strong>otomatis terhubung</strong>; jika belum, akan terhubung otomatis saat wali mendaftar pakai No. HP ini.
                </p>
            </div>

            <!-- Searchable Parent Selection (Optional) -->
            <div>
                <label for="parent_search_input" class="block text-xs font-bold text-slate-700 uppercase mb-1">
                    Atau Pilih Akun Wali Santri Manual <span class="text-slate-400 font-normal">(Opsional)</span>
                </label>

                <div class="relative" id="parent-select-container">
                    <!-- Search Input Box -->
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                            </svg>
                        </div>
                        <input type="text" id="parent_search_input" 
                            placeholder="🔍 Ketik nama, email, atau no. HP wali santri..." 
                            autocomplete="off"
                            class="w-full pl-10 pr-10 py-3 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-600 focus:border-emerald-600 text-sm font-semibold bg-white shadow-sm transition">
                        
                        <!-- Clear Search Button -->
                        <button type="button" id="clear_parent_search_btn" class="hidden absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-700 transition" title="Hapus Pilihan">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>

                    <!-- Hidden actual select for HTML form submit -->
                    <select name="parent_id" id="parent_id" class="hidden" tabindex="-1">
                        <option value="">-- Pilih Akun Wali Santri --</option>
                        @foreach($parents as $parent)
                            <option value="{{ $parent->id }}" 
                                data-name="{{ $parent->name }}"
                                data-email="{{ $parent->email }}"
                                data-phone="{{ $parent->phone ?? '-' }}"
                                {{ old('parent_id') == $parent->id ? 'selected' : '' }}>
                                {{ $parent->name }} (Email: {{ $parent->email }} - HP: {{ $parent->phone ?? '-' }})
                            </option>
                        @endforeach
                    </select>

                    <!-- Custom Dropdown Results List -->
                    <div id="parent_dropdown" class="hidden absolute z-50 left-0 right-0 mt-1 max-h-64 overflow-y-auto bg-white rounded-xl shadow-2xl border border-slate-200 divide-y divide-slate-100">
                        <!-- JS renders filtered list here -->
                    </div>
                </div>

                <!-- Selected Parent Info Card -->
                <div id="selected_parent_card" class="hidden mt-2 p-3 bg-emerald-50 rounded-xl border border-emerald-200 flex items-center justify-between text-xs transition">
                    <div class="flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-lg bg-emerald-700 text-amber-300 flex items-center justify-center font-bold text-sm shadow-sm">
                            👤
                        </span>
                        <div>
                            <span class="font-extrabold text-emerald-950 block" id="selected_parent_name">-</span>
                            <span class="text-slate-500 text-[11px]" id="selected_parent_meta">-</span>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 bg-emerald-200/80 text-emerald-900 rounded-lg font-bold text-[10px] flex items-center gap-1">
                        ✓ Terpilih
                    </span>
                </div>

                <p class="text-[11px] text-slate-500 mt-1">Wali santri harus sudah mendaftar lewat halaman register terlebih dahulu.</p>
            </div>

            <div>
                <label for="name" class="block text-xs font-bold text-slate-700 uppercase mb-1">Nama Lengkap Santri</label>
                <input type="text" name="name" id="name" value="{{ old('name') }}" required
                    class="w-full px-4 py-3 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-600 text-sm shadow-sm"
                    placeholder="Contoh: Ahmad Zaki">
            </div>

            <div>
                <label for="nis" class="block text-xs font-bold text-slate-700 uppercase mb-1">NIS (Nomor Induk Santri - Unik)</label>
                <input type="text" name="nis" id="nis" value="{{ old('nis') }}" required
                    class="w-full px-4 py-3 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-600 text-sm font-mono shadow-sm"
                    placeholder="Contoh: 2026001">
            </div>

            <div>
                <label for="room" class="block text-xs font-bold text-slate-700 uppercase mb-1">Asrama / Kamar Santri</label>
                <input type="text" name="room" id="room" value="{{ old('room') }}" required
                    class="w-full px-4 py-3 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-600 text-sm shadow-sm"
                    placeholder="Contoh: Kamar Al-Ghazali 03">
            </div>

            <div>
                <label for="initial_balance" class="block text-xs font-bold text-slate-700 uppercase mb-1">Saldo Awal (Opsional - Rp)</label>
                <input type="number" name="initial_balance" id="initial_balance" value="{{ old('initial_balance', 0) }}" min="0" step="1000"
                    class="w-full px-4 py-3 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-600 text-sm font-bold tabular-nums">
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                <a href="{{ route('admin.students.index') }}" class="text-xs font-bold text-slate-500 hover:text-slate-800">
                    &larr; Batal
                </a>
                <button type="submit" class="px-6 py-3 bg-emerald-800 hover:bg-emerald-900 text-amber-300 font-extrabold rounded-xl shadow text-sm">
                    SIMPAN SANTRI &rarr;
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let parentData = [];
    let activeParentIndex = -1;

    function initParentSearch() {
        const select = document.getElementById('parent_id');
        const input = document.getElementById('parent_search_input');
        const dropdown = document.getElementById('parent_dropdown');
        const clearBtn = document.getElementById('clear_parent_search_btn');
        const container = document.getElementById('parent-select-container');
        const form = document.getElementById('student_form');

        if (!select || !input || !dropdown) return;

        // Collect parent details from original options
        parentData = Array.from(select.options)
            .filter(opt => opt.value !== '')
            .map(opt => ({
                id: opt.value,
                name: opt.getAttribute('data-name') || opt.text,
                email: opt.getAttribute('data-email') || '',
                phone: opt.getAttribute('data-phone') || '-',
                selected: opt.selected
            }));

        // Initial setup for preselected option (e.g. old() on validation error)
        const selectedParent = parentData.find(p => p.selected);
        if (selectedParent) {
            applyParentSelection(selectedParent.id, false);
        }

        // Focus event
        input.addEventListener('focus', () => {
            renderParentDropdown(input.value);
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
            // If typing freely, clear hidden select until a valid item is chosen
            select.value = '';
            const infoCard = document.getElementById('selected_parent_card');
            if (infoCard) infoCard.classList.add('hidden');

            renderParentDropdown(input.value);
            dropdown.classList.remove('hidden');
        });

        // Clear button click
        if (clearBtn) {
            clearBtn.addEventListener('click', () => {
                select.value = '';
                input.value = '';
                clearBtn.classList.add('hidden');
                parentData.forEach(p => p.selected = false);
                const infoCard = document.getElementById('selected_parent_card');
                if (infoCard) infoCard.classList.add('hidden');
                renderParentDropdown('');
                input.focus();
            });
        }

        // Keyboard navigation
        input.addEventListener('keydown', (e) => {
            const items = dropdown.querySelectorAll('.parent-option-item');
            if (!items.length) return;

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                activeParentIndex = (activeParentIndex + 1) % items.length;
                updateActiveParentHighlight(items);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                activeParentIndex = (activeParentIndex - 1 + items.length) % items.length;
                updateActiveParentHighlight(items);
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (activeParentIndex >= 0 && activeParentIndex < items.length) {
                    items[activeParentIndex].click();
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

        // Prevent submit only if neither parent_id nor parent_phone is filled
        if (form) {
            form.addEventListener('submit', (e) => {
                const phoneInput = document.getElementById('parent_phone');
                const hasPhone = phoneInput && phoneInput.value.trim().length > 0;
                if (!select.value && !hasPhone) {
                    e.preventDefault();
                    if (phoneInput) {
                        phoneInput.focus();
                        phoneInput.classList.add('ring-2', 'ring-rose-500', 'border-rose-500');
                    }
                    alert('Silakan isi No. HP Orang Tua atau pilih salah satu akun wali santri.');
                }
            });
        }
    }

    function renderParentDropdown(query) {
        const dropdown = document.getElementById('parent_dropdown');
        const q = (query || '').toLowerCase().trim();
        activeParentIndex = -1;

        // Filter parents by name, email, or phone
        const filtered = parentData.filter(p => 
            p.name.toLowerCase().includes(q) ||
            p.email.toLowerCase().includes(q) ||
            p.phone.toLowerCase().includes(q)
        );

        if (filtered.length === 0) {
            dropdown.innerHTML = `
                <div class="p-4 text-center text-xs text-slate-500 font-medium">
                    🔍 Wali santri dengan kata kunci "<span class="font-bold text-slate-700">${escapeHtml(query)}</span>" tidak ditemukan.
                </div>
            `;
            return;
        }

        dropdown.innerHTML = filtered.map((p, idx) => `
            <div class="parent-option-item p-3 hover:bg-emerald-50 cursor-pointer transition flex items-center justify-between group ${p.selected ? 'bg-emerald-50/80 font-bold' : ''}"
                 data-id="${p.id}" data-index="${idx}">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold text-xs group-hover:bg-emerald-600 group-hover:text-white transition">
                        ${escapeHtml(p.name.charAt(0).toUpperCase())}
                    </div>
                    <div>
                        <div class="text-sm font-bold text-slate-800 group-hover:text-emerald-900">${escapeHtml(p.name)}</div>
                        <div class="text-[11px] text-slate-500 flex items-center gap-2 mt-0.5">
                            <span>✉️ ${escapeHtml(p.email)}</span>
                            <span>•</span>
                            <span>📱 ${escapeHtml(p.phone)}</span>
                        </div>
                    </div>
                </div>
                ${p.selected ? '<span class="text-[10px] font-bold text-emerald-800 bg-emerald-100 px-2 py-0.5 rounded">✓ Terpilih</span>' : ''}
            </div>
        `).join('');

        // Bind click events
        dropdown.querySelectorAll('.parent-option-item').forEach(item => {
            item.addEventListener('click', () => {
                const id = item.getAttribute('data-id');
                applyParentSelection(id, true);
                dropdown.classList.add('hidden');
            });
        });
    }

    function updateActiveParentHighlight(items) {
        items.forEach((item, idx) => {
            if (idx === activeParentIndex) {
                item.classList.add('bg-emerald-100', 'ring-1', 'ring-emerald-500');
                item.scrollIntoView({ block: 'nearest' });
            } else {
                item.classList.remove('bg-emerald-100', 'ring-1', 'ring-emerald-500');
            }
        });
    }

    function applyParentSelection(id, triggerChange = true) {
        const select = document.getElementById('parent_id');
        const input = document.getElementById('parent_search_input');
        const clearBtn = document.getElementById('clear_parent_search_btn');
        const infoCard = document.getElementById('selected_parent_card');
        const nameEl = document.getElementById('selected_parent_name');
        const metaEl = document.getElementById('selected_parent_meta');

        select.value = id;
        parentData.forEach(p => p.selected = (p.id == id));

        const selected = parentData.find(p => p.id == id);
        if (selected) {
            input.value = `${selected.name} (${selected.email})`;
            input.classList.remove('ring-2', 'ring-rose-500', 'border-rose-500');
            if (clearBtn) clearBtn.classList.remove('hidden');

            if (infoCard && nameEl && metaEl) {
                nameEl.textContent = selected.name;
                metaEl.textContent = `Email: ${selected.email} • HP: ${selected.phone}`;
                infoCard.classList.remove('hidden');
            }
        }

        if (triggerChange) {
            select.dispatchEvent(new Event('change'));
        }
    }

    function escapeHtml(str) {
        return (str || '').replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");
    }

    document.addEventListener('DOMContentLoaded', () => {
        initParentSearch();
    });
</script>
@endpush

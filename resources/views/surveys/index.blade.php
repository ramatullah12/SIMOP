<x-app-layout>
    <style>
        .survey-page-head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .survey-filter-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 14px 18px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        }
        .survey-filter-form {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
        }
        .survey-filter-select {
            width: auto !important;
            min-width: 220px;
            max-width: 100%;
            padding: 8px 32px 8px 12px !important;
            border-radius: 10px !important;
            border: 1px solid #cbd5e1 !important;
            font-size: 0.8125rem !important;
            font-weight: 600;
            color: #334155 !important;
            background-color: #f8fafc !important;
        }
        .survey-count-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 999px;
            background: #f1f5f9;
            color: #475569;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .survey-table-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
            overflow: hidden;
        }
        .survey-customer-wrap {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .survey-avatar {
            width: 34px;
            height: 34px;
            border-radius: 999px;
            background: #dbeafe;
            color: #1e40af;
            font-weight: 800;
            font-size: 0.75rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .survey-actions {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            flex-wrap: nowrap;
        }
        .survey-btn {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 6px 11px;
            border-radius: 8px;
            font-size: 0.75rem;
            font-weight: 600;
            text-decoration: none;
            line-height: 1.25;
            white-space: nowrap;
            transition: all 0.15s ease;
        }
        .survey-btn svg {
            width: 14px;
            height: 14px;
            flex-shrink: 0;
        }
        .survey-btn-muted {
            background: #f1f5f9;
            color: #334155;
            border: 1px solid #e2e8f0;
        }
        .survey-btn-muted:hover { background: #e2e8f0; color: #0f172a; }
        .survey-btn-primary {
            background: #2563eb;
            color: #ffffff;
            border: 1px solid #2563eb;
        }
        .survey-btn-primary:hover { background: #1d4ed8; }
        .survey-btn-amber {
            background: #d97706;
            color: #ffffff;
            border: 1px solid #d97706;
        }
        .survey-btn-amber:hover { background: #b45309; }
        .survey-btn-purple {
            background: #7c3aed;
            color: #ffffff;
            border: 1px solid #7c3aed;
        }
        .survey-btn-purple:hover { background: #6d28d9; }
        .survey-btn-sps {
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
        }
        .survey-btn-sps:hover { background: #dbeafe; }
        .survey-btn-result {
            background: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
        }
        .survey-btn-result:hover { background: #d1fae5; }
    </style>

    <x-slot name="header">
        <div class="survey-page-head flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900 tracking-tight sm:text-2xl">
                    @if ($role === 'direktur')
                        Persetujuan Pengajuan Survei &amp; SPS
                    @elseif ($role === 'petugas-lapangan')
                        Tugas Pelaksanaan Survei &amp; SPS
                    @elseif ($role === 'client')
                        Informasi Jadwal &amp; Riwayat Survei
                    @else
                        Manajemen Pengajuan Survei &amp; SPS
                    @endif
                </h2>
                <p class="text-xs text-slate-500 mt-1 sm:text-sm">
                    @if ($role === 'admin')
                        Buat pengajuan survei pelanggan, kirim ke Direktur untuk persetujuan, dan pantau hasil pemeriksaan lapangan.
                    @elseif ($role === 'direktur')
                        Tinjau detail pengajuan survei dari Admin, berikan persetujuan untuk otomatis menerbitkan SPS, atau tolak disertai alasan.
                    @elseif ($role === 'petugas-lapangan')
                        Daftar tugas survei yang disetujui Direktur. Laksanakan survei di lokasi dan lengkapi bukti tanda tangan digital pelanggan.
                    @else
                        Pantau status pelaksanaan survei untuk pesanan kegiatan Anda secara transparan.
                    @endif
                </p>
            </div>

            @if ($role === 'admin')
                <div>
                    <a href="{{ route('surveys.create') }}"
                       class="survey-btn survey-btn-primary inline-flex items-center gap-2 px-5 py-2.5 bg-blue-600 text-white rounded-xl font-bold text-sm hover:bg-blue-700 shadow-md hover:shadow-lg transition">
                        <svg width="16" height="16" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        Buat Pengajuan Survei
                    </a>
                </div>
            @endif
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">

            {{-- Flash Messages --}}
            @if (session('success'))
                <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 shadow-sm flex items-start gap-3">
                    <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center flex-shrink-0">
                        <svg width="18" height="18" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                    </div>
                    <div class="flex-1 text-sm text-emerald-800">
                        <p class="font-bold">Berhasil</p>
                        <p class="mt-0.5 text-xs text-emerald-700">{{ session('success') }}</p>
                    </div>
                </div>
            @endif

            @if (session('error'))
                <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 shadow-sm flex items-start gap-3">
                    <div class="w-8 h-8 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center flex-shrink-0">
                        <svg width="18" height="18" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </div>
                    <div class="flex-1 text-sm text-rose-800">
                        <p class="font-bold">Perhatian</p>
                        <p class="mt-0.5 text-xs text-rose-700">{{ session('error') }}</p>
                    </div>
                </div>
            @endif

            {{-- Filter Bar Modern --}}
            <div class="survey-filter-bar">
                <form method="GET" action="{{ route('surveys.index') }}" class="survey-filter-form">
                    <label for="statusFilterSelect" class="text-xs font-bold text-slate-500 uppercase tracking-wider whitespace-nowrap">
                        Saring Status:
                    </label>
                    <select id="statusFilterSelect" name="status" onchange="this.form.submit()" class="survey-filter-select">
                        <option value="">Semua Status ({{ $surveys->total() }})</option>
                        @foreach ($statusOptions as $val => $lbl)
                            <option value="{{ $val }}" @selected($statusFilter === $val)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                    @if ($statusFilter)
                        <a href="{{ route('surveys.index') }}" class="text-xs text-rose-600 hover:text-rose-800 font-semibold underline ml-1">
                            Reset Filter
                        </a>
                    @endif
                </form>

                <div class="survey-count-pill">
                    <span>Total:</span>
                    <strong class="text-slate-900">{{ $surveys->total() }}</strong>
                    <span>survei ditemukan</span>
                </div>
            </div>

            {{-- Tabel Data Survei --}}
            <div class="survey-table-card">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50/80">
                            <tr>
                                <th class="px-5 py-3.5 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">No. Dokumen / SPS</th>
                                <th class="px-5 py-3.5 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Pelanggan &amp; Pesanan</th>
                                <th class="px-5 py-3.5 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Kebutuhan &amp; Lokasi</th>
                                <th class="px-5 py-3.5 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Petugas &amp; Jadwal</th>
                                <th class="px-5 py-3.5 text-left text-xs font-bold text-slate-500 uppercase tracking-wider">Status Alur</th>
                                <th class="px-5 py-3.5 text-center text-xs font-bold text-slate-500 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($surveys as $survey)
                                <tr class="hover:bg-slate-50/80 transition-colors">
                                    {{-- No. Dokumen / SPS --}}
                                    <td class="px-5 py-4 align-middle whitespace-nowrap">
                                        @if ($survey->sps_number)
                                            <div class="font-bold font-mono text-blue-700 text-xs tracking-wide">
                                                {{ $survey->sps_number }}
                                            </div>
                                            <span class="text-[11px] text-slate-400 block mt-0.5">
                                                Terbit: {{ $survey->sps_issued_at?->format('d/m/Y') ?? $survey->approved_at?->format('d/m/Y') }}
                                            </span>
                                        @else
                                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-[11px] font-semibold text-slate-500 bg-slate-100">
                                                SPS Belum Terbit
                                            </span>
                                            <span class="text-[10px] text-slate-400 block mt-0.5">ID: #{{ $survey->id }}</span>
                                        @endif
                                    </td>

                                    {{-- Pelanggan & Pesanan --}}
                                    <td class="px-5 py-4 align-middle">
                                        <div class="survey-customer-wrap">
                                            <div class="survey-avatar">
                                                {{ strtoupper(substr($survey->customer_display_name, 0, 1)) }}
                                            </div>
                                            <div class="min-w-0">
                                                <p class="font-bold text-slate-900 text-sm leading-tight">{{ $survey->customer_display_name }}</p>
                                                <p class="text-xs text-slate-500 mt-0.5">
                                                    {{ $survey->order?->order_number ?? 'Pesanan -' }}
                                                    @if ($survey->order?->event_name)
                                                        &bull; {{ $survey->order->event_name }}
                                                    @endif
                                                </p>
                                            </div>
                                        </div>
                                    </td>

                                    {{-- Kebutuhan & Lokasi --}}
                                    <td class="px-5 py-4 align-middle max-w-xs">
                                        <p class="font-bold text-slate-800 text-xs leading-tight">{{ $survey->survey_type ?: 'Survei Lapangan' }}</p>
                                        <p class="text-xs text-slate-500 mt-1 flex items-center gap-1" title="{{ $survey->location }}">
                                            <svg width="13" height="13" class="w-3.5 h-3.5 text-rose-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            </svg>
                                            <span class="truncate">{{ $survey->location }}</span>
                                        </p>
                                    </td>

                                    {{-- Petugas & Jadwal --}}
                                    <td class="px-5 py-4 align-middle whitespace-nowrap">
                                        <p class="font-bold text-slate-800 text-xs leading-tight">
                                            {{ $survey->assignedUser?->name ?? 'Belum Ditentukan' }}
                                        </p>
                                        <p class="text-[11px] text-slate-500 mt-1 flex items-center gap-1">
                                            <svg width="13" height="13" class="w-3.5 h-3.5 text-slate-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                            </svg>
                                            <span>{{ $survey->scheduled_at?->format('d M Y, H:i') ?? 'Belum Terjadwal' }}</span>
                                        </p>
                                    </td>

                                    {{-- Status Alur --}}
                                    <td class="px-5 py-4 align-middle whitespace-nowrap">
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold {{ $survey->status_color }}">
                                            {{ $survey->status_label }}
                                        </span>
                                        @if ($survey->status === \App\Models\Survey::STATUS_REJECTED && $survey->rejection_notes)
                                            <p class="text-[11px] text-rose-600 mt-1 line-clamp-1 max-w-[200px]" title="{{ $survey->rejection_notes }}">
                                                Alasan: {{ $survey->rejection_notes }}
                                            </p>
                                        @endif
                                        @if ($survey->isSigned())
                                            <span class="block text-[11px] text-emerald-700 font-semibold mt-1">
                                                ✓ TTD Pelanggan Sah
                                            </span>
                                        @endif
                                    </td>

                                    {{-- Aksi --}}
                                    <td class="px-5 py-4 align-middle text-center whitespace-nowrap">
                                        <div class="survey-actions">
                                            @if ($role === 'direktur' && $survey->status === \App\Models\Survey::STATUS_WAITING_DIRECTOR)
                                                <a href="{{ route('surveys.show', $survey) }}" class="survey-btn survey-btn-purple">
                                                    Review &amp; Keputusan
                                                </a>
                                            @elseif ($role === 'petugas-lapangan')
                                                @if ($survey->status === \App\Models\Survey::STATUS_WAITING_EXECUTION)
                                                    <a href="{{ route('surveys.show', $survey) }}" class="survey-btn survey-btn-primary">
                                                        Buka SPS &amp; Mulai
                                                    </a>
                                                @elseif ($survey->status === \App\Models\Survey::STATUS_IN_PROGRESS || $survey->status === \App\Models\Survey::STATUS_WAITING_RESULT)
                                                    <a href="{{ route('surveys.edit', $survey) }}" class="survey-btn survey-btn-amber">
                                                        Isi Hasil &amp; TTD
                                                    </a>
                                                @else
                                                    <a href="{{ route('surveys.show', $survey) }}" class="survey-btn survey-btn-muted">
                                                        Rincian
                                                    </a>
                                                @endif
                                            @elseif ($role === 'admin' && $survey->isEditableByAdmin())
                                                <a href="{{ route('surveys.edit', $survey) }}" class="survey-btn survey-btn-primary">
                                                    {{ $survey->status === \App\Models\Survey::STATUS_REJECTED ? 'Perbaiki' : 'Ubah' }}
                                                </a>
                                                <a href="{{ route('surveys.show', $survey) }}" class="survey-btn survey-btn-muted">
                                                    Rincian
                                                </a>
                                            @else
                                                <a href="{{ route('surveys.show', $survey) }}" class="survey-btn survey-btn-muted">
                                                    Rincian
                                                </a>
                                            @endif

                                            @if ($survey->sps_number && $role !== 'client')
                                                <a href="{{ route('surveys.pdf.sps', $survey) }}" target="_blank"
                                                   class="survey-btn survey-btn-sps" title="Unduh SPS (PDF)">
                                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                                    </svg>
                                                    <span>SPS</span>
                                                </a>
                                            @endif

                                            @if ($survey->status === \App\Models\Survey::STATUS_DONE)
                                                <a href="{{ route('surveys.pdf.result', $survey) }}" target="_blank"
                                                   class="survey-btn survey-btn-result" title="Unduh Hasil Survei (PDF)">
                                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                                    </svg>
                                                    <span>Hasil PDF</span>
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-12 text-center">
                                        <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 mx-auto flex items-center justify-center mb-3">
                                            <svg width="24" height="24" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                            </svg>
                                        </div>
                                        <h4 class="font-bold text-slate-800 text-sm">Tidak Ada Data Survei</h4>
                                        <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">
                                            Tidak ditemukan data survei sesuai filter status yang dipilih.
                                        </p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($surveys->hasPages())
                    <div class="px-6 py-4 border-t border-slate-200 bg-slate-50">
                        {{ $surveys->links() }}
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>

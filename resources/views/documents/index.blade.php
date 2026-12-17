@extends('layouts.app')

@section('title', 'Dokumentasi Hasil Perbaikan')
@section('page_title', 'Dokumentasi Perbaikan')

@section('content')
    @php
        $isTeknisi = auth()->user()->hasRole('Teknisi');
    @endphp

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
        <div>
            <h3 class="text-base font-bold text-slate-900">Dokumentasi Hasil Perbaikan</h3>
            <p class="text-xs text-slate-500 mt-1">
                @if ($isTeknisi)
                    Unggah bukti foto sebelum dan sesudah perbaikan, tindakan yang dilakukan, serta suku cadang yang diganti.
                @else
                    Pantau dokumentasi dan bukti fisik hasil perbaikan perangkat infrastruktur teknologi.
                @endif
            </p>
        </div>
        <span class="inline-flex items-center gap-1.5 self-start px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-semibold text-slate-600">
            {{ $assignments->total() }} penugasan
        </span>
    </div>

    <!-- Pencarian & Filter Kelengkapan -->
    <form method="GET" action="{{ route('documents.index') }}" class="bg-white rounded-xl shadow-sm border border-slate-200/80 p-4 mb-5">
        <div class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-center">
            <div class="flex-1">
                <input type="text"
                       name="q"
                       value="{{ $search ?? '' }}"
                       placeholder="Cari nomor laporan, perangkat, kode aset, ruangan, atau gedung..."
                       class="w-full text-xs rounded-lg border border-slate-200 px-3.5 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
            </div>
            <div class="sm:w-56">
                <select name="kelengkapan"
                        class="w-full text-xs rounded-lg border border-slate-200 px-3 py-2 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500">
                    <option value="semua" @selected(($kelengkapan ?? 'semua') === 'semua')>Semua kelengkapan bukti</option>
                    <option value="lengkap" @selected(($kelengkapan ?? 'semua') === 'lengkap')>Lengkap (Sebelum &amp; Sesudah)</option>
                    <option value="belum_lengkap" @selected(($kelengkapan ?? 'semua') === 'belum_lengkap')>Belum Lengkap</option>
                </select>
            </div>
            <div class="flex items-center gap-2">
                <button type="submit"
                        class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition-colors shadow-sm">
                    Terapkan
                </button>
                @if (($search ?? '') !== '' || ($kelengkapan ?? 'semua') !== 'semua')
                    <a href="{{ route('documents.index') }}"
                       class="px-3.5 py-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-semibold transition-colors">
                        Reset
                    </a>
                @endif
            </div>
        </div>
    </form>

    <div class="bg-white rounded-xl shadow-sm border border-slate-200/80 overflow-hidden">
        @if ($assignments->isEmpty())
            <div class="px-6 py-14 text-center">
                <p class="text-3xl mb-3">📷</p>
                <p class="text-sm font-semibold text-slate-700">
                    {{ ($search ?? '') !== '' || ($kelengkapan ?? 'semua') !== 'semua' ? 'Tidak ada penugasan yang cocok dengan filter' : 'Belum ada penugasan untuk didokumentasikan' }}
                </p>
                <p class="text-xs text-slate-500 mt-1">
                    @if ($isTeknisi)
                        Penugasan perbaikan yang ditetapkan untuk Anda akan muncul di sini.
                    @else
                        Belum ada penugasan perbaikan yang tersedia.
                    @endif
                </p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="text-slate-400 font-bold uppercase tracking-wider border-b border-slate-100 bg-slate-50/60">
                            <th class="px-6 py-3 font-semibold">NO. LAPORAN</th>
                            <th class="px-4 py-3 font-semibold">PERANGKAT</th>
                            <th class="px-4 py-3 font-semibold">LOKASI</th>
                            @unless ($isTeknisi)
                                <th class="px-4 py-3 font-semibold">TEKNISI</th>
                            @endunless
                            <th class="px-4 py-3 font-semibold">STATUS LAPORAN</th>
                            <th class="px-4 py-3 font-semibold">FOTO DOKUMENTASI</th>
                            <th class="px-6 py-3 font-semibold text-right">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @foreach ($assignments as $assignment)
                            @php
                                $report = $assignment->report;
                                $allDocs = $assignment->progressUpdates->flatMap->documents;
                                $docsCount = $allDocs->count();
                                $hasSebelum = $allDocs->contains('jenis_dokumentasi', 'Sebelum');
                                $hasSesudah = $allDocs->contains('jenis_dokumentasi', 'Sesudah');
                                $isAktif = strtolower((string) $assignment->status_penugasan) === 'aktif';
                                $canUploadRow = auth()->user()->can('upload', [\App\Models\RepairDocument::class, $assignment]);
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="px-6 py-4 font-semibold text-slate-900 whitespace-nowrap">
                                    <div>{{ $report?->nomor_laporan ?? '-' }}</div>
                                    @unless ($isAktif)
                                        <span class="inline-block mt-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200 capitalize">
                                            {{ $assignment->status_penugasan ?? 'nonaktif' }}
                                        </span>
                                    @endunless
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap">
                                    <div class="font-medium text-slate-800">{{ $report?->device?->nama_perangkat ?? '-' }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $report?->device?->kode_aset }}</div>
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap">
                                    <div>{{ $report?->room?->nama_ruangan ?? '-' }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $report?->room?->building?->nama_gedung }}</div>
                                </td>
                                @unless ($isTeknisi)
                                    <td class="px-4 py-4 whitespace-nowrap">
                                        <div class="font-medium text-slate-800">{{ $assignment->technician?->nama ?? '-' }}</div>
                                    </td>
                                @endunless
                                <td class="px-4 py-4 whitespace-nowrap">
                                    <x-status-badge :status="$report?->status?->nama_status" />
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap">
                                    @if ($docsCount > 0)
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                📷 {{ $docsCount }} berkas
                                            </span>
                                            <span class="px-2 py-0.5 rounded text-[10px] font-semibold {{ $hasSebelum ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-slate-100 text-slate-400' }}">
                                                {{ $hasSebelum ? '✓' : '–' }} Sebelum
                                            </span>
                                            <span class="px-2 py-0.5 rounded text-[10px] font-semibold {{ $hasSesudah ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-400' }}">
                                                {{ $hasSesudah ? '✓' : '–' }} Sesudah
                                            </span>
                                        </div>
                                    @else
                                        <span class="text-slate-400 text-xs italic">Belum ada foto</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">
                                    <a href="{{ route('documents.create', $assignment) }}"
                                       class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg {{ $canUploadRow ? 'bg-blue-600 hover:bg-blue-700 text-white' : 'bg-slate-100 hover:bg-slate-200 text-slate-700' }} font-semibold transition-colors shadow-sm">
                                        {{ $canUploadRow ? 'Kelola Dokumentasi' : 'Lihat Dokumentasi' }} &rarr;
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($assignments->hasPages())
                <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/40">
                    {{ $assignments->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection

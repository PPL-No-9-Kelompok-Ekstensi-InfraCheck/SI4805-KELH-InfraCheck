@extends('layouts.app')

@section('title', 'Data Ruangan')

@section('content')
    @php
        $canUpdateRoom = auth()->user()->hasPermission('rooms.update');
        $canDeleteRoom = auth()->user()->hasPermission('rooms.delete');
        $showRoomActions = $canUpdateRoom || $canDeleteRoom;
    @endphp
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <p class="text-sm text-slate-600">Kelola ruangan dan gedung kampus. Ruangan yang direferensikan perangkat atau laporan tidak dapat dihapus.</p>
        @if (auth()->user()->hasPermission('rooms.create'))
            <a href="{{ route('rooms.create') }}" class="rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700">+ Tambah Ruangan</a>
        @endif
    </div>

    <section class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm">
        <form action="{{ route('rooms.index') }}" method="GET" class="mb-5 grid grid-cols-1 gap-3 md:grid-cols-12 md:items-start">
            <div class="md:col-span-6">
                <label for="q" class="mb-1.5 block text-sm font-medium text-slate-700">Cari ruangan</label>
                <input id="q" name="q" type="search" value="{{ $search }}" maxlength="255" placeholder="Kode/nama ruangan atau gedung" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                @error('q')
                    <p class="mt-1.5 text-sm text-red-700" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div class="md:col-span-4">
                <label for="id_gedung" class="mb-1.5 block text-sm font-medium text-slate-700">Filter gedung</label>
                <select id="id_gedung" name="id_gedung" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                    <option value="">Semua gedung</option>
                    @foreach ($buildings as $building)
                        <option value="{{ $building->id_gedung }}" @selected($selectedBuilding === $building->id_gedung)>{{ $building->kode_gedung }} — {{ $building->nama_gedung }}</option>
                    @endforeach
                </select>
                @error('id_gedung')
                    <p class="mt-1.5 text-sm text-red-700" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div class="flex items-center gap-2 md:col-span-2 md:pt-6">
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Cari</button>
                @if ($search !== '' || $selectedBuilding !== null)
                    <a href="{{ route('rooms.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Reset</a>
                @endif
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <caption class="sr-only">Daftar ruangan kampus</caption>
                <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th scope="col" class="p-3">Kode Ruangan</th>
                        <th scope="col" class="p-3">Nama Ruangan</th>
                        <th scope="col" class="p-3">Gedung</th>
                        <th scope="col" class="p-3">Perangkat</th>
                        <th scope="col" class="p-3">Laporan</th>
                        @if ($showRoomActions)
                            <th scope="col" class="p-3">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($rooms as $room)
                        <tr class="hover:bg-slate-50">
                            <td class="p-3 font-semibold text-slate-900">{{ $room->kode_ruangan }}</td>
                            <td class="p-3 text-slate-800">{{ $room->nama_ruangan }}</td>
                            <td class="p-3 text-slate-700">
                                @if ($room->building)
                                    {{ $room->building->kode_gedung }} — {{ $room->building->nama_gedung }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="p-3">{{ $room->devices_count ?? 0 }}</td>
                            <td class="p-3">{{ $room->reports_count ?? 0 }}</td>
                            @if ($showRoomActions)
                                <td class="p-3">
                                    <div class="flex items-center gap-3">
                                        @if ($canUpdateRoom)
                                            <a href="{{ route('rooms.edit', $room) }}" class="font-medium text-blue-700 hover:underline" aria-label="Edit ruangan {{ $room->kode_ruangan }}">Edit</a>
                                        @endif
                                        @if ($canDeleteRoom)
                                            <form action="{{ route('rooms.destroy', $room) }}" method="POST" onsubmit="return confirm('Hapus ruangan ini? Tindakan ini tidak dapat dibatalkan.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="font-medium text-red-700 hover:underline" aria-label="Hapus ruangan {{ $room->kode_ruangan }}">Hapus</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $showRoomActions ? 6 : 5 }}" class="p-10 text-center text-slate-500">
                                {{ ($search !== '' || $selectedBuilding !== null) ? 'Tidak ada ruangan yang sesuai dengan pencarian.' : 'Belum ada data ruangan. Tambahkan ruangan pertama Anda.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-5 space-y-3">
            <p class="text-sm text-slate-500">Total {{ $rooms->total() }} ruangan</p>
            {{ $rooms->links() }}
        </div>
    </section>
@endsection

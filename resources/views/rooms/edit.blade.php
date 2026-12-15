@extends('layouts.app')

@section('title', 'Edit Ruangan')

@section('content')
    <div class="max-w-2xl space-y-4">
        <p class="text-sm text-slate-600">Perbarui gedung, kode, atau nama ruangan sesuai kondisi lokasi kampus terkini.</p>
        <form action="{{ route('rooms.update', $room) }}" method="POST" class="space-y-5 rounded-xl border border-slate-200/80 bg-white p-6 shadow-sm">
            @csrf
            @method('PUT')
            @include('rooms._form')
        </form>
    </div>
@endsection

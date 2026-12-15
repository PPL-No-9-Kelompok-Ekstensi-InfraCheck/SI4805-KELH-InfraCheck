@extends('layouts.app')

@section('title', 'Edit Gedung')

@section('content')
    <div class="max-w-2xl space-y-4">
        <p class="text-sm text-slate-600">Perbarui kode atau nama gedung kampus. Perubahan otomatis tercermin pada seluruh ruangan terkait.</p>
        <form action="{{ route('buildings.update', $building) }}" method="POST" class="space-y-5 rounded-xl border border-slate-200/80 bg-white p-6 shadow-sm">
            @csrf
            @method('PUT')
            @include('buildings._form')
        </form>
    </div>
@endsection

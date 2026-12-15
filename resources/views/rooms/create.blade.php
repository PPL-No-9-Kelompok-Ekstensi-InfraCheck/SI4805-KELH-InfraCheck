@extends('layouts.app')

@section('title', 'Tambah Ruangan')

@section('content')
    <div class="max-w-2xl space-y-4">
        <p class="text-sm text-slate-600">Pilih gedung tempat ruangan berada lalu lengkapi kode dan nama ruangan.</p>
        <form action="{{ route('rooms.store') }}" method="POST" class="space-y-5 rounded-xl border border-slate-200/80 bg-white p-6 shadow-sm">
            @csrf
            @include('rooms._form')
        </form>
    </div>
@endsection

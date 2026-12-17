@extends('layouts.app')

@section('title', 'Tambah Gedung')

@section('content')
    <div class="max-w-2xl space-y-4">
        <p class="text-sm text-slate-600">Masukkan kode gedung unik dan nama lengkap gedung kampus untuk master lokasi infrastruktur.</p>
        <form action="{{ route('buildings.store') }}" method="POST" class="space-y-5 rounded-xl border border-slate-200/80 bg-white p-6 shadow-sm">
            @csrf
            @include('buildings._form')
        </form>
    </div>
@endsection

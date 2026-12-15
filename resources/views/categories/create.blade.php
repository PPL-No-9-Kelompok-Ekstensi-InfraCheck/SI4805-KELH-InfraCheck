@extends('layouts.app')

@section('title', 'Tambah Kategori Infrastruktur')

@section('content')
    <div class="max-w-2xl space-y-4">
        <p class="text-sm text-slate-600">Tambahkan kategori baru untuk mengelompokkan jenis perangkat infrastruktur teknologi kampus.</p>
        <form action="{{ route('categories.store') }}" method="POST" class="space-y-5 rounded-xl border border-slate-200/80 bg-white p-6 shadow-sm">
            @csrf
            @include('categories._form')
        </form>
    </div>
@endsection

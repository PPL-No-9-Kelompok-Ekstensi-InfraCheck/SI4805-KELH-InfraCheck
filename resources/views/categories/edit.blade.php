@extends('layouts.app')

@section('title', 'Edit Kategori Infrastruktur')

@section('content')
    <div class="max-w-2xl space-y-4">
        <p class="text-sm text-slate-600">Perbarui nama kategori infrastruktur. Perubahan otomatis tercermin pada seluruh jenis perangkat terkait.</p>
        <form action="{{ route('categories.update', $category) }}" method="POST" class="space-y-5 rounded-xl border border-slate-200/80 bg-white p-6 shadow-sm">
            @csrf
            @method('PUT')
            @include('categories._form')
        </form>
    </div>
@endsection

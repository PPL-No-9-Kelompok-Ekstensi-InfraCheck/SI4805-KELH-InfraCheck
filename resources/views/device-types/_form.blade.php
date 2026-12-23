<div>
    <label for="id_kategori" class="block text-sm font-medium text-slate-700 mb-1">Kategori</label>
    <select name="id_kategori" id="id_kategori"
            class="w-full rounded-lg border-slate-300 text-sm">
        <option value="">-- Pilih Kategori --</option>
        @foreach ($categories as $category)
            <option value="{{ $category->id_kategori }}" @selected(old('id_kategori', $deviceType->id_kategori ?? null) == $category->id_kategori)>
                {{ $category->nama_kategori }}
            </option>
        @endforeach
    </select>
    @error('id_kategori')
        <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
    @enderror
</div>

<div>
    <label for="nama_jenis" class="block text-sm font-medium text-slate-700 mb-1">Nama Jenis</label>
    <input type="text" name="nama_jenis" id="nama_jenis" value="{{ old('nama_jenis', $deviceType->nama_jenis ?? '') }}"
           class="w-full rounded-lg border-slate-300 text-sm" placeholder="mis. Access Point Wi-Fi">
    @error('nama_jenis')
        <p class="text-red-600 text-xs mt-1">{{ $message }}</p>
    @enderror
</div>

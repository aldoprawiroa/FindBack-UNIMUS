@extends('layouts.app')

@section('title', 'Tambah Pos Keamanan - FindBack UNIMUS')

@section('content')
<div class="container">
    <h1>Tambah Pos Keamanan</h1>

    <form method="POST" action="{{ route('admin.posts.store') }}">
        @csrf

        <div>
            <label for="name">Nama Pos</label>
            <input
                type="text"
                id="name"
                name="name"
                value="{{ is_string(old('name')) ? old('name') : '' }}"
                maxlength="100"
                required
                @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
            >

            @error('name')
                <p id="name-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="location">Lokasi Pos</label>
            <input
                type="text"
                id="location"
                name="location"
                value="{{ is_string(old('location')) ? old('location') : '' }}"
                maxlength="255"
                placeholder="Contoh: Gedung A, Lantai 1"
                @error('location') aria-invalid="true" aria-describedby="location-error" @enderror
            >

            @error('location')
                <p id="location-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="operating_hours">Jam Operasional</label>
            <input
                type="text"
                id="operating_hours"
                name="operating_hours"
                value="{{ is_string(old('operating_hours')) ? old('operating_hours') : '' }}"
                maxlength="100"
                placeholder="Contoh: 07.00-21.00 WIB atau 24 Jam"
                @error('operating_hours') aria-invalid="true" aria-describedby="operating-hours-error" @enderror
            >

            @error('operating_hours')
                <p id="operating-hours-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit">Simpan Pos</button>

        <a href="{{ route('admin.posts.index') }}">
            Batal
        </a>
    </form>
</div>
@endsection

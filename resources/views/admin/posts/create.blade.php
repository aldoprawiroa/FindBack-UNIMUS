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

        <button type="submit">Simpan Pos</button>

        <a href="{{ route('admin.posts.index') }}">
            Batal
        </a>
    </form>
</div>
@endsection

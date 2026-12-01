@extends('layouts.app')

@section('title', 'Tambah Kategori - FindBack UNIMUS')

@section('content')
<div class="container">
    <h1>Tambah Kategori</h1>

    <p>Masukkan nama kategori barang temuan.</p>

    @if ($errors->any())
        <div role="alert">
            <p>Terjadi kesalahan:</p>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.categories.store') }}">
        @csrf

        <div>
            <label for="name">Nama Kategori</label>
            <input
                type="text"
                id="name"
                name="name"
                value="{{ old('name') }}"
                maxlength="100"
                required
            >
        </div>

        <p>Slug akan dibuat otomatis berdasarkan nama kategori.</p>

        <button type="submit">Simpan Kategori</button>

        <a href="{{ route('admin.categories.index') }}">
            Batal
        </a>
    </form>
</div>
@endsection

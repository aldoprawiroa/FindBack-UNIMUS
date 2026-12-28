@extends('layouts.app')

@section('title', 'Edit Kategori - FindBack UNIMUS')

@section('content')
<div class="container">
    <h1>Edit Kategori</h1>

    <p>Perbarui nama kategori barang temuan.</p>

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

    <form method="POST" action="{{ route('admin.categories.update', $category) }}">
        @csrf
        @method('PUT')

        <div>
            <label for="name">Nama Kategori</label>
            <input
                type="text"
                id="name"
                name="name"
                value="{{ old('name', $category->name) }}"
                maxlength="100"
                required
            >
        </div>

        <p>Slug saat ini: <strong>{{ $category->slug }}</strong> (akan diperbarui otomatis jika nama berubah).</p>

        <button type="submit">Simpan Perubahan</button>

        <a href="{{ route('admin.categories.index') }}">
            Batal
        </a>
    </form>
</div>
@endsection
@extends('layouts.app')

@section('title', 'Edit Pos Keamanan - FindBack UNIMUS')

@section('content')
<div class="container">
    <h1>Edit Pos Keamanan</h1>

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

    <form method="POST" action="{{ route('admin.posts.update', $securityPost) }}">
        @csrf
        @method('PUT')

        <div>
            <label for="name">Nama Pos</label>
            <input
                type="text"
                id="name"
                name="name"
                value="{{ is_string(old('name', $securityPost->name)) ? old('name', $securityPost->name) : $securityPost->name }}"
                maxlength="100"
                required
            >
        </div>

        <div>
            <label for="is_active">Status Pos</label>

            <select id="is_active" name="is_active" required>
                <option value="1" @selected(in_array(old('is_active', $securityPost->is_active), ['1', 1, true], true))>
                    Aktif
                </option>

                <option value="0" @selected(in_array(old('is_active', $securityPost->is_active), ['0', 0, false], true))>
                    Nonaktif
                </option>
            </select>
        </div>

        <p>
            Menonaktifkan pos tidak menghapus penugasan petugas
            maupun riwayat pengembalian.
        </p>

        <button type="submit">Simpan Perubahan</button>

        <a href="{{ route('admin.posts.index') }}">
            Batal
        </a>
    </form>
</div>
@endsection

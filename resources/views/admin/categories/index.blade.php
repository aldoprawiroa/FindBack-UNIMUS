@extends('layouts.app')

@section('title', 'Daftar Kategori - FindBack UNIMUS')

@section('content')
<div class="container">
    <h1>Daftar Kategori Barang</h1>

    <p>
        Halaman pengelolaan kategori barang temuan FindBack UNIMUS.
    </p>

    <a href="{{ route('admin.categories.create') }}">
        + Tambah Kategori
    </a>

    @if (session('success'))
        <p role="status">{{ session('success') }}</p>
    @endif

    @if (session('error'))
        <p role="alert">{{ session('error') }}</p>
    @endif

    @if ($categories->isEmpty())
        <p>Belum ada kategori yang tersedia.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nama Kategori</th>
                    <th>Slug</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                @foreach ($categories as $category)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $category->name }}</td>
                        <td>{{ $category->slug }}</td>
                        <td>
                            <a href="{{ route('admin.categories.edit', $category) }}">
                                Edit
                            </a>

                            <form
                                method="POST"
                                action="{{ route('admin.categories.destroy', $category) }}"
                                style="display: inline;"
                                onsubmit="return confirm('Yakin ingin menghapus kategori ini?');"
                            >
                                @csrf
                                @method('DELETE')
                                <button type="submit">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection
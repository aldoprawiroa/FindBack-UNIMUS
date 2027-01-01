@extends('layouts.app')

@section('title', 'Daftar Pos Keamanan - FindBack UNIMUS')

@section('content')
<div class="container">
    <h1>Daftar Pos Keamanan</h1>

    <p>
        Halaman pengelolaan pos keamanan FindBack UNIMUS.
    </p>

    <a href="{{ route('admin.posts.create') }}">
        + Tambah Pos
    </a>

    @if (session('success'))
        <p role="status">{{ session('success') }}</p>
    @endif

    @if (session('error'))
        <p role="alert">{{ session('error') }}</p>
    @endif

    @if ($posts->isEmpty())
        <p>Belum ada pos keamanan yang tersedia.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nama Pos</th>
                    <th>Lokasi</th>
                    <th>Jam Operasional</th>
                    <th>Status</th>
                    <th>Petugas Ditugaskan</th>
                    <th>Barang Temuan</th>
                    <th>Riwayat Pengembalian</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                @foreach ($posts as $post)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $post->name }}</td>
                        <td>{{ $post->location ?? 'Belum diisi' }}</td>
                        <td>{{ $post->operating_hours ?? 'Belum diisi' }}</td>
                        <td>{{ $post->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                        <td>{{ $post->assigned_users_count }}</td>
                        <td>{{ $post->found_items_count }}</td>
                        <td>{{ $post->return_records_count }}</td>
                        <td>
                            <a href="{{ route('admin.posts.edit', $post) }}">
                                Edit
                            </a>

                            @if ((int) $post->assigned_users_count === 0 && (int) $post->return_records_count === 0 && (int) $post->found_items_count === 0)
                                <form method="POST" action="{{ route('admin.posts.destroy', $post) }}"
                                    onsubmit="return confirm('Hapus pos keamanan ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" aria-label="Hapus {{ $post->name }}">Hapus</button>
                                </form>
                            @else
                                <span>Pos masih digunakan; tidak dapat dihapus.</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection

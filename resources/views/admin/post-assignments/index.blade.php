@extends('layouts.app')

@section('title', 'Penugasan Pos Admin & Satpam - FindBack')

@section('content')
<div class="container">
    <h1>Penugasan Pos Admin &amp; Satpam</h1>
    <p>Atur penugasan pos keamanan aktif untuk akun admin dan petugas satpam.</p>

    <form method="GET" action="{{ route('admin.post-assignments.index') }}">
        <label for="filter_search">Cari Staf:</label>
        <input
            type="search"
            name="search"
            id="filter_search"
            value="{{ $search ?? '' }}"
            placeholder="Cari nama atau email..."
        >

        <label for="filter_role">Filter Peran:</label>
        <select name="role" id="filter_role">
            <option value="">Semua Staf</option>
            @foreach (\App\Models\User::STAFF_ROLES as $roleOption)
                <option value="{{ $roleOption }}" {{ ($selectedRole ?? null) === $roleOption ? 'selected' : '' }}>
                    {{ ucfirst($roleOption) }}
                </option>
            @endforeach
        </select>

        <label for="filter_assignment">Status Pos:</label>
        <select name="assignment" id="filter_assignment">
            <option value="">Semua Status</option>
            <option value="assigned" {{ ($selectedAssignment ?? null) === 'assigned' ? 'selected' : '' }}>
                Sudah Ditugaskan
            </option>
            <option value="unassigned" {{ ($selectedAssignment ?? null) === 'unassigned' ? 'selected' : '' }}>
                Belum Ditugaskan
            </option>
            <option value="inactive_post" {{ ($selectedAssignment ?? null) === 'inactive_post' ? 'selected' : '' }}>
                Pos Tidak Aktif
            </option>
        </select>

        <label for="filter_security_post_id">Pos:</label>
        <select name="security_post_id" id="filter_security_post_id">
            <option value="">Semua Pos</option>
            @foreach ($securityPosts as $post)
                <option value="{{ $post->id }}" {{ ($selectedPostId ?? null) === $post->id ? 'selected' : '' }}>
                    {{ $post->name }} ({{ $post->assigned_users_count }})
                </option>
            @endforeach
        </select>

        <label for="filter_sort">Urutkan:</label>
        <select name="sort" id="filter_sort">
            <option value="name" {{ ($selectedSort ?? 'name') === 'name' ? 'selected' : '' }}>
                Nama (A-Z)
            </option>
            <option value="role" {{ ($selectedSort ?? 'name') === 'role' ? 'selected' : '' }}>
                Peran
            </option>
            <option value="post" {{ ($selectedSort ?? 'name') === 'post' ? 'selected' : '' }}>
                Pos Keamanan (A-Z)
            </option>
            <option value="unassigned_first" {{ ($selectedSort ?? 'name') === 'unassigned_first' ? 'selected' : '' }}>
                Belum Ditugaskan Dulu
            </option>
        </select>

        <label for="filter_per_page">Per Halaman:</label>
        <select name="per_page" id="filter_per_page">
            @foreach (\App\Http\Controllers\AdminPostAssignmentController::PER_PAGE_OPTIONS as $perPageOption)
                <option value="{{ $perPageOption }}" {{ ($perPage ?? 10) === $perPageOption ? 'selected' : '' }}>
                    {{ $perPageOption }}
                </option>
            @endforeach
        </select>

        <button type="submit">Filter</button>
        @if ($hasActiveFilters ?? false)
            <a href="{{ route('admin.post-assignments.index') }}">Reset</a>
        @endif
    </form>

    @php
        $quickFilterBase = array_filter([
            'sort' => ($selectedSort ?? 'name') !== 'name' ? $selectedSort : null,
            'per_page' => ($perPage ?? 10) !== 10 ? $perPage : null,
        ], fn ($value) => $value !== null);
    @endphp

    <p>
        Menampilkan {{ $staffUsers->count() }}{{ $staffUsers->total() > $staffUsers->count() ? " dari {$staffUsers->total()}" : '' }} akun staf ({{ $unassignedCount }} belum ditugaskan{{ ($inactiveAssignedCount ?? 0) > 0 ? ", {$inactiveAssignedCount} di pos nonaktif" : '' }}).
        @if (($selectedRole ?? null) === \App\Models\User::ROLE_ADMIN)
            <a href="{{ route('admin.post-assignments.index', $quickFilterBase) }}" aria-current="true"><strong>Admin: {{ $adminCount ?? 0 }}</strong></a>
        @else
            <a href="{{ route('admin.post-assignments.index', [...$quickFilterBase, 'role' => \App\Models\User::ROLE_ADMIN]) }}">Admin: {{ $adminCount ?? 0 }}</a>
        @endif
        @if (($selectedRole ?? null) === \App\Models\User::ROLE_SECURITY)
            <a href="{{ route('admin.post-assignments.index', $quickFilterBase) }}" aria-current="true"><strong>Security: {{ $securityCount ?? 0 }}</strong></a>
        @else
            <a href="{{ route('admin.post-assignments.index', [...$quickFilterBase, 'role' => \App\Models\User::ROLE_SECURITY]) }}">Security: {{ $securityCount ?? 0 }}</a>
        @endif
        @if (($selectedAssignment ?? null) === 'assigned')
            <a href="{{ route('admin.post-assignments.index', $quickFilterBase) }}" aria-current="true"><strong>Filter sudah ditugaskan ({{ $assignedCount ?? 0 }})</strong></a>
        @elseif (($assignedCount ?? 0) > 0)
            <a href="{{ route('admin.post-assignments.index', [...$quickFilterBase, 'assignment' => 'assigned']) }}">Filter sudah ditugaskan ({{ $assignedCount ?? 0 }})</a>
        @endif
        @if (($selectedAssignment ?? null) === 'unassigned')
            <a href="{{ route('admin.post-assignments.index', $quickFilterBase) }}" aria-current="true"><strong>Filter belum ditugaskan</strong></a>
        @elseif ($unassignedCount > 0)
            <a href="{{ route('admin.post-assignments.index', [...$quickFilterBase, 'assignment' => 'unassigned']) }}">Filter belum ditugaskan</a>
        @endif
        @if (($selectedAssignment ?? null) === 'inactive_post')
            <a href="{{ route('admin.post-assignments.index', $quickFilterBase) }}" aria-current="true"><strong>Filter pos tidak aktif</strong></a>
        @elseif (($inactiveAssignedCount ?? 0) > 0)
            <a href="{{ route('admin.post-assignments.index', [...$quickFilterBase, 'assignment' => 'inactive_post']) }}">Filter pos tidak aktif</a>
        @endif
    </p>

    @if (session('success'))
        <p role="status">{{ session('success') }}</p>
    @endif

    @if ($errors->any())
        <div role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    @if ($staffUsers->isEmpty())
        <p>
            {{ ($hasActiveFilters ?? false) ? 'Tidak ada akun staf yang sesuai dengan filter.' : 'Belum ada akun admin atau petugas keamanan.' }}
        </p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Peran</th>
                    <th>Pos Saat Ini</th>
                    <th>Ubah Penugasan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($staffUsers as $staff)
                    <tr>
                        <td>{{ $staff->name }}@if ($staff->is(auth()->user())) (Anda)@endif</td>
                        <td>{{ $staff->email }}</td>
                        <td>{{ ucfirst($staff->role) }}</td>
                        <td>
                            @if ($staff->hasActiveSecurityPost())
                                @if (($selectedPostId ?? null) === $staff->securityPost->id)
                                    <a href="{{ route('admin.post-assignments.index', $quickFilterBase) }}" aria-current="true">
                                        <strong>{{ $staff->securityPost->name }}</strong>
                                    </a>
                                @else
                                    <a href="{{ route('admin.post-assignments.index', [...$quickFilterBase, 'security_post_id' => $staff->securityPost->id]) }}">
                                        {{ $staff->securityPost->name }}
                                    </a>
                                @endif
                            @elseif ($staff->securityPost)
                                {{ $staff->securityPost->name }} (Nonaktif)
                            @else
                                Belum ditugaskan
                            @endif
                        </td>
                        <td>
                            <form method="POST" action="{{ route('admin.post-assignments.update', $staff) }}" style="display: inline;">
                                @csrf
                                @method('PATCH')
                                @include('admin.post-assignments._filter_inputs')

                                <label for="security_post_id_{{ $staff->id }}" class="sr-only">
                                    Pos untuk {{ $staff->name }}
                                </label>
                                <select name="security_post_id" id="security_post_id_{{ $staff->id }}">
                                    <option value="">-- Belum Ditugaskan --</option>
                                    @foreach ($securityPosts as $post)
                                        <option value="{{ $post->id }}"
                                            {{ $staff->isAssignedTo($post) ? 'selected' : '' }}>
                                            {{ $post->name }}
                                        </option>
                                    @endforeach
                                </select>

                                <button type="submit" aria-label="Simpan pos untuk {{ $staff->name }}">Simpan</button>
                            </form>

                            @if ($staff->hasAssignedSecurityPost())
                                <form method="POST" action="{{ route('admin.post-assignments.update', $staff) }}" style="display: inline;">
                                    @csrf
                                    @method('PATCH')
                                    @include('admin.post-assignments._filter_inputs')
                                    <input type="hidden" name="security_post_id" value="">
                                    <button type="submit" aria-label="Lepas pos untuk {{ $staff->name }}">Lepas Pos</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if ($staffUsers->hasPages())
            <div class="pagination">
                {{ $staffUsers->links() }}
            </div>
        @endif
    @endif
</div>
@endsection

@if ($selectedRole ?? null)
    <input type="hidden" name="filter_role" value="{{ $selectedRole }}">
@endif
@if ($selectedAssignment ?? null)
    <input type="hidden" name="filter_assignment" value="{{ $selectedAssignment }}">
@endif
@if (($selectedPostId ?? null) !== null)
    <input type="hidden" name="filter_security_post_id" value="{{ $selectedPostId }}">
@endif
@if (($search ?? '') !== '')
    <input type="hidden" name="filter_search" value="{{ $search }}">
@endif
@if (($selectedSort ?? 'name') !== 'name')
    <input type="hidden" name="filter_sort" value="{{ $selectedSort }}">
@endif
@if (($perPage ?? 10) !== 10)
    <input type="hidden" name="filter_per_page" value="{{ $perPage }}">
@endif
@if ($staffUsers->currentPage() > 1)
    <input type="hidden" name="filter_page" value="{{ $staffUsers->currentPage() }}">
@endif

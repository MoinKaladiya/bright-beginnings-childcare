@extends('layouts.app')
@section('title', 'Children')
@section('subtitle', 'Enrolments, family contacts and every little detail in one place.')
@section('actions')<a class="btn btn-outline-primary"
        href="{{ route('children.export', request()->only('search', 'group_id', 'status')) }}">
    Export CSV</a>@if(auth()->user()->isHeadAdmin())<a class="btn btn-primary" href="{{ route('children.create') }}">+ Add Child</a>@endif @endsection
@section('content')
    <form method="get" class="panel filterPanel">
        <div class="row g-3 align-items-end">
            <div class="col-lg-4"><label for="search" class="form-label">Search by child name</label><input
                    class="form-control" id="search" name="search" placeholder="Search children…"
                    value="{{ request('search') }}" maxlength="100"></div>
            <div class="col-md-4 col-lg-3"><label for="group_id" class="form-label">Group</label><select class="form-select"
                    name="group_id" id="group_id">
                    <option value="">All groups</option>
                    @foreach ($groups as $group)
                        <option value="{{ $group->id }}" @selected(request('group_id') == $group->id)>{{ $group->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 col-lg-2"><label for="status" class="form-label">Status</label><select
                    class="form-select" name="status" id="status">
                    <option value="">All statuses</option>
                    @foreach (['Active', 'Inactive', 'Withdrawn'] as $status)
                        <option @selected(request('status') === $status)>{{ $status }}</option>
                    @endforeach
                </select></div>
            <div class="col-md-4 col-lg-3 d-flex gap-2"><button class="btn btn-primary">Apply filters</button><a
                    href="{{ route('children.index') }}" class="btn btn-light">Reset</a></div>
        </div>
    </form>
    <section class="panel mt-4">
        <div class="panelHeader">
            <h2>Child records <span class="countBadge">{{ $children->total() }}</span></h2><span
                class="small text-secondary">Fictional demo records</span>
        </div>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Child</th>
                        <th>Group</th>
                        <th>Guardian</th>
                        <th>Enrolled</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($children as $child)
                        <tr>
                            <td><a class="nameLink"
                                    href="{{ route('children.show', $child) }}">{{ $child->name }}</a><small
                                    class="cellNote">{{ $child->dateOfBirth->age }} years old</small></td>
                            <td>{{ $child->group->name }}</td>
                            <td>{{ $child->guardianName }}<small class="cellNote">{{ $child->guardianPhone }}</small></td>
                            <td class="text-nowrap">{{ $child->enrolmentDate->format('d M Y') }}</td>
                            <td><x-status :value="$child->status" /></td>
                            <td>
                                <div class="tableActions"><a href="{{ route('children.show', $child) }}">View</a>@if(auth()->user()->isHeadAdmin())<a
                                        href="{{ route('children.edit', $child) }}">Edit</a>
                                    <form method="post" action="{{ route('children.destroy', $child) }}"
                                        data-confirm="Permanently delete this child and all linked attendance? This cannot be undone. Use Withdrawn status to keep history.">
                                        @csrf @method('DELETE')<button class="linkDanger" type="submit">Delete</button>
                                    </form>@endif
                                </div>
                            </td>
                        </tr>
                    @empty<tr>
                            <td colspan="6" class="emptyState">No records found. Try different filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="paginationArea">{{ $children->links() }}</div>
    </section>
@endsection

@extends('layouts.app')
@section('title', 'Attendance History')
@section('subtitle', 'Look back at recorded attendance by child and date range.')
@section('actions')<a class="btn btn-primary" href="{{ route('attendance.index') }}">
    Mark attendance</a>@endsection
@section('content')
    <form class="panel filterPanel" method="get">
        <div class="row g-3 align-items-end">
            <div class="col-lg-4"><label for="child_id" class="form-label">Child</label><select class="form-select"
                    name="child_id" id="child_id">
                    <option value="">All children</option>
                    @foreach ($children as $child)
                        <option value="{{ $child->id }}" @selected(request('child_id') == $child->id)>{{ $child->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 col-lg-2"><label class="form-label" for="fromDate">From date</label><input
                    class="form-control" type="date" name="fromDate" id="fromDate" value="{{ request('fromDate') }}">
            </div>
            <div class="col-md-4 col-lg-2"><label class="form-label" for="toDate">To date</label><input
                    class="form-control" type="date" name="toDate" id="toDate" value="{{ request('toDate') }}"></div>
            <div class="col-md-4 d-flex gap-2"><button class="btn btn-primary">Apply filters</button><a
                    class="btn btn-light" href="{{ route('attendance.history') }}">Reset</a></div>
        </div>
    </form>
    <section class="panel mt-4">
        <div class="panelHeader">
            <h2>Recorded attendance</h2><span class="countBadge">{{ $attendances->total() }} records</span>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Child</th>
                        <th>Current group</th>
                        <th>Status</th>
                        <th>Remarks</th>
                        <th>Last updated by</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($attendances as $attendance)
                        <tr>
                            <td class="text-nowrap">{{ $attendance->attendanceDate->format('d M Y') }}</td>
                            <td><a class="nameLink"
                                    href="{{ route('children.show', $attendance->child) }}">{{ $attendance->child->name }}</a>
                            </td>
                            <td>{{ $attendance->child->group->name }}</td>
                            <td><x-status :value="$attendance->status" /></td>
                            <td>{{ $attendance->remarks ?: '—' }}</td>
                            <td>{{ $attendance->updatedByUser?->name ?? 'Not recorded' }}</td>
                            <td><a
                                    href="{{ route('attendance.index', ['date' => $attendance->attendanceDate->toDateString(), 'group_id' => $attendance->child->group_id]) }}">Edit
                                    day</a></td>
                    </tr>@empty<tr>
                            <td class="emptyState" colspan="7">No attendance records match these filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="paginationArea">{{ $attendances->links() }}</div>
    </section>
@endsection

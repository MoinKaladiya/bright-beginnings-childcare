@extends('layouts.app')
@section('title', 'Daily Attendance')
@section('subtitle', 'A quick check-in for every child, every working day.')
@section('actions')<a class="btn btn-outline-primary" href="{{ route('attendance.history') }}">
    View history</a>@endsection
@section('content')
    <form method="get" class="panel filterPanel">
        <div class="row g-3 align-items-end">
            <div class="col-md-4"><label for="date" class="form-label">Attendance date</label><input class="form-control"
                    type="date" name="date" id="date" value="{{ $attendanceDate }}"
                    max="{{ today()->toDateString() }}" required></div>
            <div class="col-md-4"><label for="group_id" class="form-label">Group</label><select name="group_id"
                    id="group_id" class="form-select">
                    <option value="">All groups</option>
                    @foreach ($groups as $group)
                        <option value="{{ $group->id }}" @selected(request('group_id') == $group->id)>{{ $group->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4"><button class="btn btn-primary">Load children</button></div>
        </div>
    </form>
    @if ($closureReason)
        <div class="alert alert-warning mt-4">{{ $closureReason }} Please select a working day.</div>
    @else
        <form class="panel mt-4" action="{{ route('attendance.store') }}" method="post">@csrf<input type="hidden"
                name="attendanceDate" value="{{ $attendanceDate }}"><input type="hidden" name="group_id"
                value="{{ request('group_id') }}">
            <div class="panelHeader">
                <div>
                    <h2>{{ \Carbon\Carbon::parse($attendanceDate)->format('l, d M Y') }}</h2>
                    <p>{{ $children->count() }} eligible children · Unmarked is not counted as absent.</p>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table attendanceTable">
                    <thead>
                        <tr>
                            <th>Child</th>
                            <th>Group</th>
                            <th>Attendance</th>
                            <th>Remarks (optional)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($children as $child)
                            @php $record = $records->get($child->id); @endphp
                            <tr>
                                <td><span class="nameLink">{{ $child->name }}</span><input type="hidden"
                                        name="records[{{ $loop->index }}][child_id]" value="{{ $child->id }}"></td>
                                <td>{{ $child->group->name }}</td>
                                <td>
                                    @php
                                        $rowIndex = $loop->index;
                                        $selectedStatus = old('records.' . $rowIndex . '.status', $record?->status) ?? '';
                                    @endphp
                                    <div class="attendanceChoices" role="group" aria-label="Attendance for {{ $child->name }}">
                                        @foreach (['Present' => 'Mark Present', 'Absent' => 'Mark Absent', '' => 'Unmarked'] as $value => $label)
                                            @php $choiceId = 'attendance-' . $child->id . '-' . ($value ?: 'Unmarked'); @endphp
                                            <input type="radio" class="btn-check" id="{{ $choiceId }}"
                                                name="records[{{ $rowIndex }}][status]" value="{{ $value }}"
                                                @checked($selectedStatus === $value)>
                                            <label class="btn btn-sm attendanceChoice choice{{ $value ?: 'Unmarked' }}"
                                                for="{{ $choiceId }}">{{ $label }}</label>
                                        @endforeach
                                    </div>
                                </td>
                                <td><input class="form-control" name="records[{{ $loop->index }}][remarks]"
                                        value="{{ old('records.' . $loop->index . '.remarks', $record?->remarks) }}"
                                        maxlength="255" aria-label="Remarks for {{ $child->name }}"
                                        placeholder="Add a short note"></td>
                            </tr>
                        @empty<tr>
                                <td colspan="4" class="emptyState">No eligible children for this date and group.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="formFooter">
                <p class="small text-secondary mb-0">Choose a status, then click Save Attendance. Unmarked clears that day's
                    record when saved.</p><button class="btn btn-primary" @disabled($children->isEmpty())>Save Attendance</button>
            </div>
        </form>
    @endif
@endsection

@extends('layouts.app')
@section('title', $child->name)
@section('subtitle', 'Child profile and attendance records.')
@section('actions')<a class="btn btn-outline-primary" href="{{ route('children.index') }}">
    Back to children</a>@if(auth()->user()->isHeadAdmin())<a class="btn btn-primary" href="{{ route('children.edit', $child) }}">Edit details</a>@endif @endsection
@section('content')
    <div class="row g-4">
        <div class="col-lg-5">
            <section class="panel p-4">
                <div class="profileHeading"><span class="profileAvatar">{{ mb_substr($child->name, 0, 1) }}</span>
                    <div>
                        <h2>{{ $child->name }}</h2>
                        <p class="mb-2">{{ $child->group->name }} · {{ $child->dateOfBirth->age }} years old</p><x-status
                            :value="$child->status" />
                    </div>
                </div>
                <dl class="detailList">
                    <dt>Date of birth</dt>
                    <dd>{{ $child->dateOfBirth->format('d M Y') }}</dd>
                    <dt>Enrolment date</dt>
                    <dd>{{ $child->enrolmentDate->format('d M Y') }}</dd>
                    <dt>Last attendance date</dt>
                    <dd>{{ $child->lastAttendanceDate?->format('d M Y') ?? 'Ongoing enrolment' }}</dd>
                    <dt>Guardian</dt>
                    <dd>{{ $child->guardianName }}<br>{{ $child->guardianPhone }}<br>{{ $child->guardianEmail }}</dd>
                    <dt>Emergency contact</dt>
                    <dd>{{ $child->emergencyContactName }}<br>{{ $child->emergencyContactPhone }}<br>{{ $child->emergencyRelationship }}
                    </dd>
                    <dt>Address</dt>
                    <dd>{{ $child->address ?: 'Not provided' }}</dd>
                </dl>
            </section>
        </div>
        <div class="col-lg-7">
            <section class="panel">
                <div class="panelHeader">
                    <h2>Attendance history</h2><a
                        href="{{ route('attendance.history', ['child_id' => $child->id]) }}">Filter history →</a>
                </div>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($attendances as $attendance)
                                <tr>
                                    <td>{{ $attendance->attendanceDate->format('d M Y') }}</td>
                                    <td><x-status :value="$attendance->status" /></td>
                                    <td>{{ $attendance->remarks ?: '—' }}</td>
                            </tr>@empty<tr>
                                    <td class="emptyState" colspan="3">No attendance recorded yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="paginationArea">{{ $attendances->links() }}</div>
            </section>
        </div>
    </div>
@endsection

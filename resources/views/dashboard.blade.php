@extends('layouts.app')
@section('title', 'Dashboard')
@section('subtitle', 'A little overview of your centre today.')
@section('actions')<a href="{{ route('attendance.index') }}" class="btn btn-primary">
    <x-icon name="check" />Mark attendance</a>@endsection
@section('content')
    <section class="welcomeBanner">
        <div><span class="eyebrow">EVERY CHILD, EVERY DAY</span>
            <h2>A good day starts with care.</h2>
            <p>Keep enrolments organised and give every little step your attention.</p>
        </div><img src="{{ asset('sun.svg') }}" width="90" height="90" alt="">
    </section>
    @if ($closureReason)
        <div class="alert alert-warning">{{ $closureReason }} Today's attendance counts are zero.</div>
    @endif
    <div class="statsGrid">
        @foreach ([['Total children', $totalChildren, 'people', 'All enrolment records'], ['Active enrolments', $activeChildren, 'layers', 'Currently enrolled'], ['Present today', $present, 'check', 'Attendance recorded'], ['Absent today', $absent, 'clock', 'Attendance recorded'], ['Unmarked today', $unmarked, 'report', 'Awaiting attendance']] as $stat)
            <div class="statCard">
                <div class="statTop"><span>{{ $stat[0] }}</span><x-icon :name="$stat[2]" /></div>
                <strong>{{ $stat[1] }}</strong><small>{{ $stat[3] }}</small>
            </div>
        @endforeach
    </div>
    <div class="row g-4 mt-1">
        <div class="col-xl-8">
            <section class="panel">
                <div class="panelHeader">
                    <div>
                        <h2>Recent enrolments</h2>
                        <p>The latest additions to our centre.</p>
                    </div><a href="{{ route('children.index') }}">View all children →</a>
                </div>
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>Child</th>
                                <th>Group</th>
                                <th>Enrolled</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentChildren as $child)
                                <tr>
                                    <td><a class="nameLink"
                                            href="{{ route('children.show', $child) }}">{{ $child->name }}</a></td>
                                    <td>{{ $child->group->name }}</td>
                                    <td>{{ $child->enrolmentDate->format('d M Y') }}</td>
                                    <td><x-status :value="$child->status" /></td>
                            </tr>@empty<tr>
                                    <td colspan="4" class="emptyState">No children enrolled yet. @if(auth()->user()->isHeadAdmin())<a
                                            href="{{ route('children.create') }}">Add the first child</a>.@endif</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
        <div class="col-xl-4">
            <section class="panel">
                <div class="panelHeader">
                    <h2>Our groups</h2>@if(auth()->user()->isHeadAdmin())<a href="{{ route('groups.index') }}">Manage →</a>@endif
                </div>
                <div class="p-4">
                    @forelse($groups as $group)
                        <div class="groupSummary"><span>{{ $group->name }}</span><span
                            class="countBadge">{{ $group->children_count }} children</span></div>@empty<p
                            class="text-secondary">Add a group to start enrolments.</p>
                    @endforelse
                </div>
            </section>
            <section class="holidayNote mt-4"><x-icon name="sun" />
                <div><strong>{{ $nextHoliday ? $nextHoliday->name : 'Centre schedule' }}</strong>
                    <p>{{ $nextHoliday ? $nextHoliday->holidayDate->format('l, d M Y') : 'Open Monday to Friday. Closed on weekends.' }}
                    </p>@if(auth()->user()->isHeadAdmin())<a href="{{ route('holidays.index') }}">View holidays →</a>@endif
                </div>
            </section>
        </div>
    </div>
@endsection

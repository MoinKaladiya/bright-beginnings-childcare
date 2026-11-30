@extends('layouts.app')
@section('title', 'Monthly Reports')
@section('subtitle', 'A clear picture of attendance, one month at a time.')
@section('actions')<a class="btn btn-outline-primary"
        href="{{ route('reports.index', array_merge(request()->only('month', 'group_id', 'child_id'), ['format' => 'csv'])) }}">
    Export CSV</a><button class="btn btn-primary" type="button" id="printReport">Print Report</button>@endsection
@section('content')
    <form method="get" class="panel filterPanel noPrint">
        <div class="row g-3 align-items-end">
            <div class="col-md-3"><label for="month" class="form-label">Month</label><input class="form-control"
                    type="month" id="month" name="month" value="{{ $month }}"
                    max="{{ today()->format('Y-m') }}" required></div>
            <div class="col-md-3"><label for="group_id" class="form-label">Current group</label><select class="form-select"
                    id="group_id" name="group_id">
                    <option value="">All groups</option>
                    @foreach ($groups as $group)
                        <option value="{{ $group->id }}" @selected(request('group_id') == $group->id)>{{ $group->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3"><label for="child_id" class="form-label">Child</label><select class="form-select"
                    id="child_id" name="child_id">
                    <option value="">All children</option>
                    @foreach ($children as $child)
                        <option value="{{ $child->id }}" @selected(request('child_id') == $child->id)>{{ $child->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2"><button class="btn btn-primary">View report</button><a class="btn btn-light"
                    href="{{ route('reports.index') }}">Reset</a></div>
        </div>
    </form>
    <div class="reportNote">Monday–Friday only, excluding holidays. Counts cover each child's enrolment period through
        {{ $endDate->format('d M Y') }}. Unmarked days are shown separately.</div>
    <section class="panel mt-3">
        <div class="panelHeader">
            <div>
                <h2>{{ \Carbon\Carbon::parse($month . '-01')->format('F Y') }} attendance</h2>
                <p>{{ count($rows) }} children · Groups reflect current assignments.</p>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table reportTable">
                <thead>
                    <tr>
                        <th>Child</th>
                        <th>Current group</th>
                        <th>Working days</th>
                        <th>Present</th>
                        <th>Absent</th>
                        <th>Recorded</th>
                        <th>Unmarked</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td class="nameLink">{{ $row['child']->name }}</td>
                            <td>{{ $row['child']->group->name }}</td>
                            <td>{{ $row['workingDays'] }}</td>
                            <td><span class="reportPresent">{{ $row['present'] }}</span></td>
                            <td>{{ $row['absent'] }}</td>
                            <td>{{ $row['recorded'] }}</td>
                            <td>{{ $row['unmarked'] }}</td>
                    </tr>@empty<tr>
                            <td colspan="7" class="emptyState">No children match this month and these filters.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if (count($rows))
                    <tfoot>
                        <tr>
                            <th colspan="2">Totals (child-days)</th>
                            @foreach (['workingDays', 'present', 'absent', 'recorded', 'unmarked'] as $key)
                                <th>{{ array_sum(array_column($rows, $key)) }}</th>
                            @endforeach
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </section>
@endsection

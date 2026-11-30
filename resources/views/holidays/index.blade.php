@extends('layouts.app')
@section('title', 'Holidays')
@section('subtitle', 'Plan centre closures. Saturdays and Sundays are already excluded.')
@section('content')
    <div class="row g-4">
        <div class="col-lg-4">
            <form class="panel p-4" method="post" action="{{ route('holidays.store') }}">@csrf<h2 class="mb-4">Add a holiday
                </h2><x-field name="name" label="Holiday name" :required="true" maxlength="100" /><x-field
                    name="holidayDate" label="Date" type="date" :required="true" />
                <p class="small text-secondary">Dates with saved attendance cannot be made holidays.</p><button
                    class="btn btn-primary">Add Holiday</button>
            </form>
        </div>
        <div class="col-lg-8">
            <section class="panel">
                <div class="panelHeader">
                    <h2>Centre holidays</h2><span class="countBadge">{{ $holidays->total() }}</span>
                </div>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Holiday</th>
                                <th>Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($holidays as $holiday)
                                <tr>
                                    <td>{{ $holiday->name }}</td>
                                    <td class="text-nowrap">{{ $holiday->holidayDate->format('D, d M Y') }}</td>
                                    <td>
                                        <form method="post" action="{{ route('holidays.destroy', $holiday) }}"
                                            data-confirm="Remove this holiday? This date will count as a working day in attendance reports.">
                                            @csrf @method('DELETE')<button class="linkDanger">Remove</button></form>
                                    </td>
                            </tr>@empty<tr>
                                    <td colspan="3" class="emptyState">No holidays added yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="paginationArea">{{ $holidays->links() }}</div>
            </section>
        </div>
    </div>
@endsection

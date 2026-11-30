@extends('layouts.app')
@section('title', $child->exists ? 'Edit Child' : 'Add Child')
@section('subtitle', 'Keep child and guardian details accurate. Fields marked * are required.')
@section('actions')<a class="btn btn-outline-primary" href="{{ route('children.index') }}">
    Back to children</a>@endsection
@section('content')
    @if ($groups->isEmpty())
        <div class="alert alert-warning">Create a group before enrolling a child. <a href="{{ route('groups.create') }}">Add
                Group</a></div>
    @endif
    <form method="post" action="{{ $child->exists ? route('children.update', $child) : route('children.store') }}"
        class="panel formPanel">@csrf @if ($child->exists)
            @method('PUT')
        @endif
        <div class="formSection">
            <h2>Child details</h2>
            <p>Basic information and enrolment.</p>
            <div class="row">
                <div class="col-md-6"><x-field name="name" label="Child full name" :value="$child->name" :required="true"
                        maxlength="100" /></div>
                <div class="col-md-6"><x-field name="dateOfBirth" label="Date of birth" type="date" :value="$child->dateOfBirth?->toDateString()"
                        :required="true" :max="today()->toDateString()" /></div>
                <div class="col-md-6"><x-field name="enrolmentDate" label="Enrolment date" type="date" :value="$child->enrolmentDate?->toDateString() ?? today()->toDateString()"
                        :required="true" :max="today()->toDateString()" /></div>
                <div class="col-md-6 mb-3"><label for="group_id" class="form-label">Assigned group <span
                            class="requiredMark">*</span></label><select
                        class="form-select @error('group_id') is-invalid @enderror" id="group_id" name="group_id" required>
                        <option value="">Select a group</option>
                        @foreach ($groups as $group)
                            <option value="{{ $group->id }}" @selected(old('group_id', $child->group_id) == $group->id)>{{ $group->name }}</option>
                        @endforeach
                    </select>
                    @error('group_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <a class="small mt-2 d-inline-block" href="{{ route('groups.create') }}" target="_blank" rel="noopener">
                        + Add New Group (opens in a new tab)</a><button class="btn btn-link btn-sm" type="button"
                        id="refreshGroups" data-url="{{ route('children.create') }}">Refresh groups</button><span
                        id="groupRefreshStatus" class="small" role="status"></span>
                </div>
            </div>
        </div>
        <div class="formSection">
            <h2>Parent / guardian</h2>
            <p>The main person to contact.</p>
            <div class="row">
                <div class="col-md-6"><x-field name="guardianName" label="Guardian name" :value="$child->guardianName" :required="true"
                        maxlength="100" /></div>
                <div class="col-md-6"><x-field name="guardianPhone" label="Guardian mobile number" :value="$child->guardianPhone"
                        :required="true" type="tel" inputmode="numeric" pattern="[6-9][0-9]{9}" maxlength="10"
                        placeholder="10-digit Indian mobile number" /></div>
                <div class="col-md-6"><x-field name="guardianEmail" label="Guardian email (optional)" type="email"
                        :value="$child->guardianEmail" maxlength="255" /></div>
                <div class="col-md-6"><x-field name="address" label="Address (optional)" :value="$child->address"
                        maxlength="500" /></div>
            </div>
        </div>
        <div class="formSection">
            <h2>Emergency contact</h2>
            <p>Someone we can reach when urgent help is needed.</p>
            <div class="row">
                <div class="col-md-6"><x-field name="emergencyContactName" label="Emergency contact name" :value="$child->emergencyContactName"
                        :required="true" maxlength="100" /></div>
                <div class="col-md-6"><x-field name="emergencyContactPhone" label="Emergency mobile number"
                        :value="$child->emergencyContactPhone" :required="true" type="tel" inputmode="numeric" pattern="[6-9][0-9]{9}"
                        maxlength="10" /></div>
                <div class="col-md-6"><x-field name="emergencyRelationship" label="Relationship (optional)"
                        :value="$child->emergencyRelationship" maxlength="60" /></div>
            </div>
        </div>
        <div class="formSection">
            <h2>Enrolment status</h2>
            <div class="row">
                <div class="col-md-6 mb-3"><label for="status" class="form-label">Status <span
                            class="requiredMark">*</span></label><select class="form-select" id="status" name="status"
                        required>
                        @foreach (['Active', 'Inactive', 'Withdrawn'] as $status)
                            <option @selected(old('status', $child->status ?? 'Active') === $status)>{{ $status }}</option>
                        @endforeach
                    </select></div>
                <div class="col-md-6" id="lastDateField"><x-field name="lastAttendanceDate" label="Last attendance date"
                        type="date" :value="$child->lastAttendanceDate?->toDateString()" :max="today()->toDateString()" /></div>
            </div>
            <p class="small text-secondary">For Inactive or Withdrawn records, enter the final eligible attendance date.
                History is kept. Reactivating resumes the same enrolment period; past unmarked days remain visible.</p>
        </div>
        <div class="formFooter"><a class="btn btn-light" href="{{ route('children.index') }}">Cancel</a><button
                class="btn btn-primary"
                @disabled($groups->isEmpty())>{{ $child->exists ? 'Save Changes' : 'Enrol Child' }}</button></div>
    </form>
@endsection

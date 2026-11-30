@extends('layouts.app')
@section('title', $group->exists ? 'Edit Group' : 'Add Group')
@section('subtitle', 'Give your group a clear name and a short description.')
@section('content')
    <form class="panel p-4 narrowForm" method="post"
        action="{{ $group->exists ? route('groups.update', $group) : route('groups.store') }}">@csrf @if ($group->exists)
            @method('PUT')
        @endif
        <x-field name="name" label="Group name" :value="$group->name" :required="true" maxlength="80"
            placeholder="e.g. Toddlers" />
        <div class="mb-4"><label for="description" class="form-label">Description (optional)</label>
            <textarea class="form-control" id="description" name="description" maxlength="255" rows="3">{{ old('description', $group->description) }}</textarea>
        </div>
        <div class="d-flex gap-2"><button
                class="btn btn-primary">{{ $group->exists ? 'Save Changes' : 'Add Group' }}</button><a class="btn btn-light"
                href="{{ route('groups.index') }}">Cancel</a></div>
    </form>
@endsection

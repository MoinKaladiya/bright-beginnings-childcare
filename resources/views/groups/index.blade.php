@extends('layouts.app')
@section('title', 'Groups')
@section('subtitle', 'Small groups, thoughtful care. Organise your centre here.')
@section('actions')<a class="btn btn-primary" href="{{ route('groups.create') }}">
    + Add Group</a>@endsection
@section('content')
    <div class="row g-4">
        @forelse($groups as $group)
            <div class="col-md-6 col-xl-4">
                <section class="panel groupCard"><span class="groupIcon"><x-icon name="layers" /></span>
                    <h2>{{ $group->name }}</h2>
                    <p class="text-secondary">{{ $group->description ?: 'No description added.' }}</p><a
                        href="{{ route('children.index', ['group_id' => $group->id]) }}"
                        class="countBadge">{{ $group->children_count }} assigned children</a>
                    <div class="groupActions"><a href="{{ route('groups.edit', $group) }}"
                            class="btn btn-outline-primary btn-sm">Edit group</a>
                        <form method="post" action="{{ route('groups.destroy', $group) }}"
                            data-confirm="Delete this group? Groups with assigned children cannot be deleted.">@csrf
                            @method('DELETE')<button class="linkDanger" type="submit">Delete</button></form>
                    </div>
                </section>
        </div>@empty<div class="col-12">
                <div class="panel emptyState">No groups yet. Add your first group to start enrolling children.</div>
            </div>
        @endforelse
    </div>
    <div class="mt-4">{{ $groups->links() }}</div>
@endsection

@extends('admin.layout')
@section('title', 'Destinations')
@section('content')
    <section class="admin-panel" aria-label="Destinations">
        <div class="admin-toolbar">
            <h2>Manage destinations</h2>
            <a class="button" href="{{ route('admin.destinations.create') }}">+ Add destination</a>
        </div>
        <div class="admin-table-wrap">
            <table class="admin-table" role="table">
                <thead role="rowgroup"><tr role="row"><th scope="col">Destination</th><th scope="col">Actions</th></tr></thead>
                <tbody role="rowgroup">
                    @forelse ($destinations as $destination)
                        <tr role="row">
                            <td class="admin-record-name" role="cell">{{ $destination->name }}</td>
                            <td class="admin-record-actions" role="cell">
                                <div class="admin-actions">
                                    <a class="outline admin-edit" href="{{ route('admin.destinations.edit', $destination->id) }}">Edit</a>
                                    <form action="{{ route('admin.destinations.destroy', $destination->id) }}" method="post" onsubmit="return confirm('Delete this destination?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="outline admin-delete">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr class="admin-empty"><td colspan="2">No destinations yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection

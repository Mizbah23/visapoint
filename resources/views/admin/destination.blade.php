@extends('admin.layout')
@section('title', $destination ? 'Edit destination' : 'Add destination')
@section('content')
    <form class="request-form admin-form" method="post" action="{{ $destination ? route('admin.destinations.update', $destination->id) : route('admin.destinations.store') }}">
        @csrf
        @if ($destination) @method('PUT') @endif
        <label>Destination name<input name="name" value="{{ old('name', $destination?->name) }}" required maxlength="120"></label>
        <label>Description<textarea name="description" rows="5" maxlength="1000">{{ old('description', $destination?->description) }}</textarea></label>
        <div class="admin-actions"><button class="button">Save destination</button><a class="outline" href="{{ route('admin.destinations.index') }}">Cancel</a></div>
    </form>
@endsection

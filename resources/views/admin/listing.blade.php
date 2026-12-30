@extends('admin.layout')
@section('title', $listing ? 'Edit listing' : 'Add listing')
@section('content')
    <form class="listing-editor" method="post" enctype="multipart/form-data" action="{{ $listing ? route('admin.listings.update', $listing->id) : route('admin.listings.store') }}">
        @csrf
        @if ($listing) @method('PUT') @endif
        <section class="request-form listing-editor-details" aria-labelledby="listing-details-title">
            <h2 id="listing-details-title">Listing details</h2>
            <label>Listing name<input name="name" placeholder="e.g. Cox’s Bazar Coastal Escape" value="{{ old('name', $listing?->name) }}" required maxlength="150"></label>
            <div class="listing-destination">
                <label id="listing-destination-label" for="listing-destination">Destination</label>
                <span class="listing-select">
                    <select id="listing-destination" name="destination_id" required>
                        <option value="">Choose a destination</option>
                        @foreach ($destinations as $destination)
                            <option value="{{ $destination->id }}" @selected((string) old('destination_id', $listing?->destination_id) === (string) $destination->id)>{{ $destination->name }}</option>
                        @endforeach
                    </select>
                </span>
                <span class="error" data-destination-error hidden>Choose a destination.</span>
            </div>
            @if ($destinations->isEmpty())
                <a href="{{ route('admin.destinations.create') }}">Create a destination first</a>
            @endif
            <div class="admin-form-row">
                <label>Type
                    <span class="listing-select">
                        <select name="type">
                            @foreach ($types as $value => $label)
                                <option value="{{ $value }}" @selected(old('type', $listing?->type) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </span>
                </label>
                <label>Category
                    <span class="listing-select">
                        <select name="category">
                            @foreach ($categories as $value => $label)
                                <option value="{{ $value }}" @selected(old('category', $listing?->category) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </span>
                </label>
            </div>
            <div class="admin-form-row">
                <label>Duration<input name="duration" placeholder="e.g. 3 days, 2 nights" value="{{ old('duration', $listing?->duration) }}" required maxlength="100"></label>
                <label>Price in BDT<input name="price" type="number" min="0" max="4294967295" value="{{ old('price', $listing?->price) }}"></label>
            </div>
            <label>Description<textarea name="description" rows="5" maxlength="10000" required>{{ old('description', $listing?->description) }}</textarea></label>
        </section>

        <section class="request-form listing-editor-media" aria-labelledby="listing-photo-title">
            <h2 id="listing-photo-title">Cover photo</h2>
            <p>This photo appears on the listing card and detail page.</p>
            @php
                $currentPhoto = $listing?->image;
                $previewUrl = match (true) {
                    $currentPhoto === null => null,
                    str_starts_with($currentPhoto, 'listing-photos/') => route('listing.photo', basename($currentPhoto)),
                    str_starts_with($currentPhoto, 'https://') => $currentPhoto,
                    default => asset('images/'.$currentPhoto.'.jpg'),
                };
            @endphp
            <label class="listing-upload" data-image-upload="5">
                <span class="listing-upload-frame">
                    <img data-photo-preview @if ($previewUrl) src="{{ $previewUrl }}" @else hidden @endif alt="Cover photo preview">
                    <span data-photo-placeholder @if ($previewUrl) hidden @endif>Photo preview</span>
                </span>
                <span class="outline">{{ $listing ? 'Replace photo' : 'Choose photo' }}</span>
                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" aria-describedby="listing-photo-help" @required(! $listing)>
            </label>
            <p id="listing-photo-help">JPEG, PNG or WebP. Maximum 5 MB.</p>
            <p class="listing-upload-status" data-photo-status role="status"></p>
        </section>

        <div class="listing-editor-actions admin-actions">
            <a class="outline" href="{{ route('admin.dashboard') }}">Cancel</a>
            <button class="button">{{ $listing ? 'Save changes' : 'Create listing' }}</button>
        </div>
    </form>
@endsection

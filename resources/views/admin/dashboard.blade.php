@extends('admin.layout')
@section('title', 'Manage travel catalog')
@section('content')
    <section class="admin-panel" aria-labelledby="listings-title">
        <div class="admin-toolbar">
            <h2 id="listings-title">Packages, hotels & services</h2>
            <a class="button" href="{{ route('admin.listings.create') }}">+ Add listing</a>
        </div>
        <div class="admin-table-wrap">
            <table class="admin-table" role="table">
                <thead role="rowgroup"><tr role="row"><th scope="col">Listing</th><th scope="col">Destination</th><th scope="col">Type</th><th scope="col">Actions</th></tr></thead>
                <tbody role="rowgroup">
                    @forelse ($listings as $listing)
                        <tr role="row">
                            <td class="admin-record-name" role="cell"><a href="{{ route('travel', ['path' => ($listing->type === 'hotel' ? 'hotels/' : 'service/').$listing->slug]) }}">{{ $listing->name }}</a></td>
                            <td class="admin-record-meta" role="cell"><span class="admin-mobile-label" aria-hidden="true">Destination</span>{{ $listing->destination }}</td>
                            <td class="admin-record-meta" role="cell"><span class="admin-mobile-label" aria-hidden="true">Type</span><span class="admin-type">{{ $listing->type === 'tour' ? 'Tour package' : ucfirst($listing->type) }}</span></td>
                            <td class="admin-record-actions" role="cell">
                                <div class="admin-actions">
                                    <a class="outline admin-edit" href="{{ route('admin.listings.edit', $listing->id) }}">Edit</a>
                                    <form action="{{ route('admin.listings.destroy', $listing->id) }}" method="post" onsubmit="return confirm('Delete this listing from the public catalog?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="outline admin-delete">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr class="admin-empty"><td colspan="4">No listings yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($listings->hasPages())
            <nav class="admin-pagination admin-actions" aria-label="Listings pages">
                @if ($listings->previousPageUrl()) <a class="outline" href="{{ $listings->previousPageUrl() }}">Previous</a> @endif
                <span>Page {{ $listings->currentPage() }}</span>
                @if ($listings->nextPageUrl()) <a class="outline" href="{{ $listings->nextPageUrl() }}">Next</a> @endif
            </nav>
        @endif
    </section>
@endsection

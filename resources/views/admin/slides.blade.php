@extends('admin.layout')

@section('heading', 'Side Slideshows')
@section('intro', 'Manage the portrait photos beside the desktop homepage hero.')

@section('admin-content')
    @if (app()->environment('local') && config('site.side_slideshows'))
        <p class="admin-alert">Local preview is available. Enable each panel here and open the homepage at 1536 pixels or wider.</p>
    @elseif (app()->environment('local'))
        <p class="admin-alert">To preview the panels locally, set SITE_SIDE_SLIDESHOWS=true in the local environment.</p>
    @elseif (!config('site.side_slideshows'))
        <p class="admin-alert">Public slideshows are off pending advertising and hosting-policy review. You can prepare both panels here.</p>
    @endif

    @foreach (['left', 'right'] as $side)
        <section id="{{ $side }}" class="admin-panel">
            <div class="admin-panel-header">
                <h2>{{ ucfirst($side) }} slideshow</h2>
                <form method="post" action="{{ route('admin.slides.toggle', $side) }}">
                    @csrf @method('PUT')
                    <input type="hidden" name="enabled" value="{{ $sides[$side] ? '0' : '1' }}">
                    <button class="button admin-secondary">{{ $sides[$side] ? 'Disable' : 'Enable' }} {{ $side }} slideshow</button>
                </form>
            </div>
            @foreach ($slides->get($side, collect()) as $slide)
                <article class="admin-image-row">
                    <img src="{{ route('admin.slides.preview', $slide) }}" width="112" height="112" alt="Current photo for {{ $slide->product->name }}" loading="lazy">
                    <div>
                        <strong>{{ $slide->product->name }}</strong>
                        <p>{{ $slide->enabled ? 'Enabled' : 'Disabled' }}</p>
                        <div class="admin-actions">
                            @foreach (['up' => 'Move up', 'down' => 'Move down'] as $direction => $label)
                                <form method="post" action="{{ route('admin.slides.move', $slide) }}">
                                    @csrf
                                    <button class="button admin-secondary" name="direction" value="{{ $direction }}" @disabled($direction === 'up' ? $loop->parent->first : $loop->parent->last)>{{ $label }}</button>
                                </form>
                            @endforeach
                            <form method="post" action="{{ route('admin.slides.destroy', $slide) }}" data-confirm="Remove this slideshow photo?">
                                @csrf @method('DELETE')
                                <button class="button admin-secondary admin-danger">Remove slide</button>
                            </form>
                        </div>
                        <details><summary>Edit slide</summary>
                            @include('admin.partials.slide-form', ['existing' => $slide])
                        </details>
                    </div>
                </article>
            @endforeach
            <div class="admin-panel-footer">
                <h3>Add a {{ $side }} slide</h3>
                @include('admin.partials.slide-form', ['existing' => null])
            </div>
        </section>
    @endforeach
@endsection

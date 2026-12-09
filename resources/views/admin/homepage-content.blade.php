@extends('admin.layout')

@section('heading', 'Homepage Content')

@section('admin-content')
    <div class="homepage-editor">
        <section class="admin-panel">
            <form action="{{ route('admin.homepage-content.update') }}" method="post" id="homepage-content-form" data-homepage-editor>
                @csrf @method('PUT')
                <div class="admin-fields homepage-editor-fields">
                    @foreach ($fields as $field => [$label, $limit, $rows])
                        <label @class(['admin-field', 'full' => $rows !== null])>
                            {{ $label }}
                            @if ($rows !== null)
                                <textarea name="{{ $field }}" maxlength="{{ $limit }}" rows="{{ $rows }}" required>{{ $copy[$field] }}</textarea>
                            @else
                                <input name="{{ $field }}" type="text" maxlength="{{ $limit }}" value="{{ $copy[$field] }}" required>
                            @endif
                        </label>
                    @endforeach
                </div>
            </form>
            <div class="admin-panel-footer admin-actions">
                <button class="button" type="submit" form="homepage-content-form">Save Changes</button>
                <form method="post" action="{{ route('admin.homepage-content.restore') }}" data-confirm="Restore the default homepage content?">
                    @csrf @method('DELETE')
                    <button class="button admin-secondary" type="submit">Restore Default</button>
                </form>
            </div>
        </section>
        <section class="admin-panel">
            <div class="admin-panel-header"><h2>Live preview</h2></div>
            <div class="homepage-preview" data-homepage-preview>
                @include('partials.homepage-copy', ['copy' => $copy, 'preview' => true])
            </div>
        </section>
    </div>
@endsection

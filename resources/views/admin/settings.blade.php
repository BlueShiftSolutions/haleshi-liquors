@extends('admin.layout')

@section('heading', 'Store settings')
@section('intro', 'Manage the information customers see. Leave unconfirmed details blank.')

@section('admin-content')
    <form class="admin-panel" method="post" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data">
        @csrf @method('PUT')
        <div class="admin-panel-header"><h2>Business and contact</h2></div>
        <div class="admin-fields">
            <label class="admin-field">Business name<input name="business_name" maxlength="100" value="{{ $adminText(old('business_name', $store->business_name)) }}"></label>
            <label class="admin-field">Contact number<input type="tel" name="phone" maxlength="40" value="{{ $adminText(old('phone', $store->phone)) }}"></label>
            <label class="admin-field">Contact email<input type="email" name="email" maxlength="254" value="{{ $adminText(old('email', $store->email)) }}"></label>
            <label class="admin-field">Address<input name="address" maxlength="255" value="{{ $adminText(old('address', $store->address)) }}"></label>
            <label class="admin-field full">Store description<textarea name="description" maxlength="4000" rows="4">{{ $adminText(old('description', $store->description)) }}</textarea></label>
            <label class="admin-field full">Google Maps Place ID<input name="maps_place_id" maxlength="255" value="{{ $adminText(old('maps_place_id', $store->maps_place_id)) }}"><small>Used for directions and the Google Reviews link. When changing listings, replace the embed URL too.</small></label>
            <label class="admin-field full">Google Maps embed URL<input type="url" name="maps_embed_url" maxlength="4096" value="{{ $adminText(old('maps_embed_url', $store->maps_embed_url)) }}"><small>In Google Maps choose Share → Embed a map. Paste only the iframe src URL starting with https://www.google.com/maps/embed?pb=</small></label>
        </div>
        <div class="admin-panel-header separated"><h2>Social links</h2></div>
        <div class="admin-fields">
            @foreach (['facebook_url' => 'Facebook', 'instagram_url' => 'Instagram', 'tiktok_url' => 'TikTok'] as $field => $label)
                <label class="admin-field">{{ $label }}<input type="url" name="{{ $field }}" maxlength="500" value="{{ $adminText(old($field, $store->{$field})) }}" placeholder="https://"></label>
            @endforeach
        </div>
        @php($hours = old('hours', $store->exists ? $store->hours->toArray() : []))
        @php($hours = is_array($hours) ? array_filter($hours, 'is_array') : [])
        <div class="admin-panel-header separated"><div><h2>Opening hours</h2><p>Use Nepal local time. For midnight, enter 00:00 and select Closes next day. Leave a day without an interval when closed.</p></div></div>
        <div class="admin-fields" data-repeat>
            <div class="admin-repeated full" data-rows data-next="{{ $hours ? max(array_map('intval', array_keys($hours))) + 1 : 0 }}">
                @foreach($hours as $index => $interval)
                    @include('admin.partials.hour', compact('index', 'interval'))
                @endforeach
            </div>
            <template>@include('admin.partials.hour', ['index' => '__INDEX__', 'interval' => []])</template>
            <button type="button" class="button admin-secondary" data-add>Add opening interval</button>
        </div>
        <div class="admin-panel-header separated"><div><h2>Storefront images</h2><p>JPEG, PNG or WebP, up to 5 MiB and 4 megapixels.</p></div></div>
        <div class="admin-fields">
            @foreach (['logo' => 'Business logo', 'hero' => 'Homepage hero image'] as $slot => $label)
                <div class="admin-asset">
                    @php($key = $store->{$slot.'_key'})
                    @if ($key)
                        <img src="{{ route('store-media.show', [$slot, $key]) }}" width="240" height="140" alt="Current {{ strtolower($label) }}">
                    @endif
                    <label class="admin-field">{{ $label }}<input type="file" name="{{ $slot }}" accept="image/jpeg,image/png,image/webp"></label>
                    @if ($key)
                        <label class="admin-check"><input type="checkbox" name="remove_{{ $slot }}" value="1" data-confirm-change="Remove the current image when you save?"> Remove current image</label>
                    @endif
                </div>
            @endforeach
        </div>
        <div class="admin-panel-footer"><button class="button">Save store settings</button></div>
    </form>
@endsection

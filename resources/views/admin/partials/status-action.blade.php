<form method="post" action="{{ route('admin.products.status', $product) }}" @isset($confirm) data-confirm="{{ $confirm }}" @endisset>
    @csrf
    <input type="hidden" name="action" value="{{ $action }}">
    <button class="button {{ $action === 'publish' ? '' : 'admin-secondary' }} {{ $action === 'archive' ? 'admin-danger' : '' }}">{{ $label }}</button>
</form>

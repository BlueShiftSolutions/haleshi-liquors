@extends('admin.layout')

@section('heading', 'Change password')
@section('intro', 'Use a unique password with at least 14 characters.')

@section('admin-content')
    <form class="admin-panel admin-password-form" method="post" action="{{ route('admin.password.update') }}">
        @csrf @method('PUT')
        <div class="admin-fields">
            <label class="admin-field full">Current password<input name="current_password" type="password" autocomplete="current-password" required></label>
            <label class="admin-field full">New password<input name="password" type="password" autocomplete="new-password" minlength="14" required></label>
            <label class="admin-field full">Confirm new password<input name="password_confirmation" type="password" autocomplete="new-password" minlength="14" required></label>
        </div>
        <div class="admin-panel-footer"><button class="button">Change password</button></div>
    </form>
@endsection

<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PasswordController
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => 'required|string|max:72',
            'password' => 'required|string|min:14|max:72|confirmed|different:current_password',
        ]);
        $current = $data['current_password'];
        $next = $data['password'];
        $administrator = $request->user();
        if (strlen($current) > 72 || str_contains($current, "\0") || ! Hash::check($current, $administrator->password)) {
            throw ValidationException::withMessages(['current_password' => 'The current password is incorrect.']);
        }
        if (strlen($next) > 72 || str_contains($next, "\0")) {
            throw ValidationException::withMessages(['password' => 'Use at most 72 bytes and no null characters.']);
        }
        $administrator->password = Hash::make($next);
        $administrator->save();
        $request->session()->regenerate(true);

        return to_route('admin.password.edit')->with('status', 'Password changed.');
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AccountController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user();

        return view('account.edit', [
            'user'     => $user,
            'isAdmin'  => $user->role === 'admin',
            'colleges' => config('estudyantipid.colleges'),
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $rules = [
            'name'  => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ];

        if ($user->role === 'student') {
            $rules['college'] = ['required', Rule::in(config('estudyantipid.colleges'))];
        }

        $user->fill($request->validateWithBag('profile', $rules))->save();

        return redirect()->route('account.edit')->with('status', 'profile-updated');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'confirmed', PasswordRule::min(8), 'different:current_password'],
        ]);

        // The User model's "hashed" cast hashes this for us.
        $request->user()->forceFill(['password' => $data['password']])->save();

        return redirect()->route('account.edit')->with('status', 'password-updated');
    }
}

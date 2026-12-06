<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user()->load(['clientProfile', 'eoProfile']);

        return view('profile.edit', compact('user'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $rules = [
            'name'  => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ];

        if ($user->isClient()) {
            $rules += [
                'nama_instansi' => ['nullable', 'string', 'max:255'],
                'nama_pic'      => ['nullable', 'string', 'max:255'],
                'no_hp'         => ['nullable', 'string', 'max:50', 'regex:/^[0-9+\-\s()]*$/'],
                'alamat'        => ['nullable', 'string', 'max:1000'],
            ];
        } else {
            $rules += [
                'nama_staff' => ['nullable', 'string', 'max:255'],
                'jabatan'    => ['nullable', 'string', 'max:255'],
            ];
        }

        $data = $request->validate($rules, [
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'no_hp.regex'  => 'Nomor HP hanya boleh berisi angka, spasi, +, -, dan tanda kurung.',
        ], [
            'name' => 'nama akun', 'nama_instansi' => 'nama instansi', 'nama_pic' => 'nama PIC',
            'no_hp' => 'nomor HP', 'nama_staff' => 'nama staf',
        ]);

        $user->update(['name' => $data['name'], 'email' => $data['email']]);

        if ($user->isClient()) {
            $user->clientProfile()->updateOrCreate(
                ['user_id' => $user->id],
                collect($data)->only(['nama_instansi', 'nama_pic', 'no_hp', 'alamat'])->all()
            );
        } else {
            $user->eoProfile()->updateOrCreate(
                ['user_id' => $user->id],
                collect($data)->only(['nama_staff', 'jabatan'])->all()
            );
        }

        return back()->with('success', 'Profil disimpan.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'confirmed', PasswordRule::min(8), 'different:current_password'],
        ], [
            'current_password.current_password' => 'Password saat ini salah.',
            'password.different'                => 'Password baru harus berbeda dari password saat ini.',
        ], [
            'current_password' => 'password saat ini', 'password' => 'password baru',
        ]);

        $request->user()->update(['password' => $request->password]);

        return back()->with('success', 'Password diubah.');
    }
}

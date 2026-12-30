<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('portal.profile.edit', [
            'user' => $request->user(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $isMitra = $user->isMitra();

        $validated = $request->validate([
            'name' => [$isMitra ? 'nullable' : 'required', 'string', 'max:100'],
            'phone_number' => ['required', 'string', 'max:30'],
            'company_name' => [$isMitra ? 'required' : 'nullable', 'string', 'max:150'],
            'company_address' => [$isMitra ? 'required' : 'nullable', 'string', 'max:255'],
            'company_pic_name' => [$isMitra ? 'required' : 'nullable', 'string', 'max:100'],
            'company_npwp' => ['nullable', 'string', 'max:50'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'phone_number.required' => 'Nomor WhatsApp wajib diisi.',
            'company_name.required' => 'Nama perusahaan wajib diisi.',
            'company_address.required' => 'Alamat perusahaan wajib diisi.',
            'company_pic_name.required' => 'Nama PIC / Akuntan perusahaan wajib diisi.',
        ]);

        if ($isMitra) {
            $user->company_name = $validated['company_name'];
            $user->company_address = $validated['company_address'];
            $user->company_pic_name = $validated['company_pic_name'];
            $user->company_npwp = $validated['company_npwp'] ?? null;
            $user->name = $validated['company_name'];
        } else {
            $user->name = $validated['name'];
        }

        $user->phone_number = $validated['phone_number'];
        $user->save();

        return redirect()
            ->route('portal.profile.edit')
            ->with('success', $isMitra ? 'Profil perusahaan Anda berhasil diperbarui.' : 'Profil dan nomor WhatsApp Anda berhasil diperbarui.');
    }
}

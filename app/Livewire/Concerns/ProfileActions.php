<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

trait ProfileActions
{
    public function saveProfile(): void
    {
        $user = auth()->user();
        $validated = $this->validate([
            'profileFirstName' => ['required', 'string', 'max:255'],
            'profileLastName' => ['required', 'string', 'max:255'],
            'profileEmail' => ['required', 'email', 'lowercase', 'max:255', Rule::unique('members', 'email')->ignore($user->m_id, 'm_id')],
            'profileUsername' => ['required', 'lowercase', 'alpha_dash', 'min:3', 'max:32', Rule::unique('members', 'username')->ignore($user->m_id, 'm_id')],
        ]);

        DB::transaction(function () use ($user, $validated): void {
            $user->fill([
                'first_name' => $validated['profileFirstName'],
                'last_name' => $validated['profileLastName'],
                'email' => $validated['profileEmail'],
                'username' => $validated['profileUsername'],
            ])->save();
        });

        session()->flash('notice', 'Your account and member details have been updated.');
    }

    public function changePassword(): void
    {
        $validated = $this->validate([
            'currentPassword' => ['required', 'string'],
            'newPassword' => ['required', 'string', 'min:12', 'confirmed:newPasswordConfirmation'],
        ]);

        $user = auth()->user();
        if (! Hash::check($validated['currentPassword'], $user->password)) {
            $this->addError('currentPassword', 'The current password is incorrect.');

            return;
        }

        $user->password = $validated['newPassword'];
        $user->save();
        $this->reset(['currentPassword', 'newPassword', 'newPasswordConfirmation']);
        session()->flash('notice', 'Your password has been changed.');
    }
}

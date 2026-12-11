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
            'profileEmail' => ['required', 'email', 'lowercase', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'profileUsername' => ['required', 'lowercase', 'alpha_dash', 'min:3', 'max:32', Rule::unique('users', 'username')->ignore($user->id)],
        ]);

        $member = DB::table('members')->where('user_id', $user->id)->first();
        $duplicateMember = DB::table('members')
            ->where('first_name', $validated['profileFirstName'])
            ->where('last_name', $validated['profileLastName'])
            ->when($member, fn ($query) => $query->where('m_id', '!=', $member->m_id))
            ->exists();
        if ($duplicateMember) {
            $this->addError('profileFirstName', 'A member with this name already exists.');

            return;
        }

        DB::transaction(function () use ($user, $validated): void {
            $user->fill([
                'name' => $validated['profileFirstName'].' '.$validated['profileLastName'],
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

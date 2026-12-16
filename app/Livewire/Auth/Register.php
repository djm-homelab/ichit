<?php

namespace App\Livewire\Auth;

use App\Models\Member;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Register extends Component
{
    public string $firstName = '';

    public string $lastName = '';

    public string $email = '';

    public string $username = '';

    public string $password = '';

    public string $passwordConfirmation = '';

    public function register(): mixed
    {
        $validated = $this->validate([
            'firstName' => ['required', 'string', 'max:255'],
            'lastName' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:members,email'],
            'username' => ['required', 'string', 'lowercase', 'alpha_dash', 'min:3', 'max:32', 'unique:members,username'],
            'password' => ['required', 'string', 'min:12', 'confirmed:passwordConfirmation'],
        ]);

        $member = DB::transaction(fn () => Member::create([
            'first_name' => $validated['firstName'],
            'last_name' => $validated['lastName'],
            'title_id' => DB::table('titles')->where('title_name', 'Other')->value('title_id'),
            'pays_subs' => true,
            'active' => true,
            'balance' => 0,
            'email' => $validated['email'],
            'username' => $validated['username'],
            'password' => $validated['password'],
        ]));

        Auth::login($member);
        session()->regenerate();

        return redirect()->route('sales');
    }

    public function render()
    {
        return view('livewire.auth.register')->layout('components.layouts.guest');
    }
}

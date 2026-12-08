<?php

namespace App\Livewire\Auth;

use App\Models\User;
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
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'username' => ['required', 'string', 'lowercase', 'alpha_dash', 'min:3', 'max:32', 'unique:users,username'],
            'password' => ['required', 'string', 'min:12', 'confirmed:passwordConfirmation'],
        ]);

        $user = DB::transaction(fn () => User::create([
            'name' => $validated['firstName'].' '.$validated['lastName'],
            'first_name' => $validated['firstName'],
            'last_name' => $validated['lastName'],
            'email' => $validated['email'],
            'username' => $validated['username'],
            'password' => $validated['password'],
        ]));

        Auth::login($user);
        session()->regenerate();

        return redirect()->route('home');
    }

    public function render()
    {
        return view('livewire.auth.register')->layout('components.layouts.guest');
    }
}

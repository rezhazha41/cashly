<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

new #[Layout('components.layouts.guest')] class extends Component {
    public string $email = '';
    public string $password = '';
    public bool $remember = false;

    public function login()
    {
        $this->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt(['email' => $this->email, 'password' => $this->password, 'is_active' => true], $this->remember)) {
            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        // update last_login_at
        Auth::user()->update(['last_login_at' => now()]);

        session()->regenerate();

        return redirect()->intended('/dashboard');
    }
}; ?>

<div>
    <div class="mb-8 text-center">
        <h2 class="text-3xl font-bold text-white tracking-tight">CASHLY POS</h2>
        <p class="text-sm text-gray-500 mt-2 font-medium">Masuk ke akun Anda untuk melanjutkan</p>
    </div>

    <form wire:submit="login" class="space-y-6">
        <div>
            <label for="email" class="block text-sm font-medium text-slate-300">Email Address</label>
            <input wire:model="email" id="email" type="email" required autofocus class="mt-1 block w-full rounded-lg border-[#334155] shadow-sm focus:border-rose-500 focus:ring-rose-500 sm:text-sm p-2.5 border transition-all">
            @error('email') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-300">Password</label>
            <input wire:model="password" id="password" type="password" required class="mt-1 block w-full rounded-lg border-[#334155] shadow-sm focus:border-rose-500 focus:ring-rose-500 sm:text-sm p-2.5 border transition-all">
            @error('password') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
        </div>

        <div class="flex items-center justify-between">
            <div class="flex items-center">
                <input wire:model="remember" id="remember" type="checkbox" class="h-4 w-4 rounded border-[#334155] text-rose-600 focus:ring-rose-500">
                <label for="remember" class="ml-2 block text-sm text-white">Ingat Saya</label>
            </div>
        </div>

        <div class="mt-6">
            <button type="submit" class="w-full flex justify-center py-3 px-4 rounded-lg shadow text-sm font-bold text-white bg-rose-600 hover:bg-rose-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-rose-500">
                Masuk Sistem
            </button>
        </div>
    </form>
</div>


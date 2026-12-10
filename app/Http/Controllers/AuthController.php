<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    public function showLogin(): Response
    {
        return Inertia::render('Auth/Login', [
            'status' => session('status'),
            'portal' => 'client',
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        return $this->attemptLogin($request, [User::ROLE_CLIENT], 'client');
    }

    public function showStaffLogin(): Response
    {
        return Inertia::render('Auth/Login', [
            'status' => session('status'),
            'portal' => 'staff',
        ]);
    }

    public function staffLogin(Request $request): RedirectResponse
    {
        return $this->attemptLogin($request, [User::ROLE_ADMIN, User::ROLE_BARBER], 'staff');
    }

    /**
     * @param  array<int, string>  $allowedRoles
     */
    private function attemptLogin(Request $request, array $allowedRoles, string $portal): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors([
                'email' => 'Las credenciales no coinciden con nuestros registros.',
            ])->onlyInput('email');
        }

        $user = $request->user();

        if (! $user->is_active) {
            Auth::logout();

            return back()->withErrors(['email' => 'Tu cuenta está desactivada.'])->onlyInput('email');
        }

        if (! in_array($user->role, $allowedRoles, true)) {
            Auth::logout();

            $message = $portal === 'client'
                ? 'Esta área es solo para clientes. Si eres parte del personal, entra por /acceso.'
                : 'Esta área es solo para el personal. Si eres cliente, entra por /login.';

            return back()->withErrors(['email' => $message])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended($this->homeFor($user));
    }

    public function showRegister(): Response
    {
        return Inertia::render('Auth/Register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:180', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = DB::transaction(fn () => User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => $validated['password'],
            'role' => User::ROLE_CLIENT,
            'is_active' => true,
        ]));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('client.dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public static function homeFor(User $user): string
    {
        return match ($user->role) {
            User::ROLE_ADMIN => route('admin.dashboard'),
            User::ROLE_BARBER => route('barber.agenda'),
            default => route('client.dashboard'),
        };
    }
}

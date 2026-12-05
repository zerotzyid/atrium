<?php

namespace Pterodactyl\Http\Controllers\Auth;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\Users\UserCreationService;

class RegisterController extends Controller
{
    public function __construct(private UserCreationService $userCreation)
    {
    }

    /**
     * Create a new user account from the public registration form.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        if (!(bool) config('registration.enabled', true)) {
            abort(404);
        }

        $data = $request->validate([
            'name_first' => 'required|string|max:191',
            'name_last' => 'nullable|string|max:191',
            'email' => 'required|email|max:191|unique:users,email',
            'username' => 'required|string|min:3|max:191|regex:/^[\w\d.\-]+$/|unique:users,username',
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = $this->userCreation->handle([
            'name_first' => $data['name_first'],
            'name_last' => $data['name_last'] ?? '',
            'email' => $data['email'],
            'username' => $data['username'],
            'password' => $data['password'],
            'language' => 'en',
            'root_admin' => false,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended('/');
    }
}
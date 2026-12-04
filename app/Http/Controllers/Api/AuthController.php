<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        /** @var User|null $user */
        $user = User::where('email', $data['email'])->first();

        if (! $user || ! $user->password || ! Auth::guard('web')->attempt($data)) {
            throw ValidationException::withMessages([
                'email' => 'Email atau password salah.',
            ]);
        }

        if (! $user->status_aktif) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'Akun Anda dinonaktifkan admin.',
            ]);
        }

        $request->session()->regenerate();

        return response()->json([
            'user' => $user->fresh()->load('divisiRelasi:id,nama'),
            'redirect' => $user->role->homePath(),
        ]);
    }

    public function googleRedirect(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    public function googleCallback(Request $request): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            return redirect()->away($this->frontendUrl('/login?error=google'));
        }

        /** @var User|null $user */
        $user = User::where('google_id', $googleUser->getId())
            ->orWhere('email', $googleUser->getEmail())
            ->first();

        if (! $user) {
            $user = User::create([
                'name' => $googleUser->getName(),
                'email' => $googleUser->getEmail(),
                'google_id' => $googleUser->getId(),
                'role' => UserRole::StaffMuda,
                'foto' => $googleUser->getAvatar(),
            ]);
        } else {
            if (! $user->status_aktif) {
                return redirect()->away($this->frontendUrl('/login?error=nonaktif'));
            }
            $user->google_id ??= $googleUser->getId();
            $user->save();
        }

        Auth::guard('web')->login($user, true);
        $request->session()->regenerate();

        return redirect()->away($this->homeUrlFor($user));
    }

    private function homeUrlFor(User $user): string
    {
        $home = $user->role->homePath();

        return $user->role === UserRole::StaffMuda
            ? $this->frontendUrl($home)
            : url($home);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $request->user()->load('divisiRelasi:id,nama'),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()?->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(['message' => 'Logged out']);
    }

    private function frontendUrl(string $path = ''): string
    {
        $base = rtrim(config('app.frontend_url') ?: env('FRONTEND_URL', url('/')), '/');

        return $base.$path;
    }
}

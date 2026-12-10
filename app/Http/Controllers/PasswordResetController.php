<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class PasswordResetController extends Controller
{
    public function create(): Response
    {
        return $this->resetFormResponse();
    }

    public function store(Request $request): RedirectResponse|Response
    {
        $validator = Validator::make($request->all(), [
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        if ($validator->fails()) {
            return $this->resetFormResponse(
                token: is_string($request->input('token')) ? $request->input('token') : '',
                email: is_string($request->input('email')) ? $request->input('email') : '',
                errorMessage: $validator->errors()->first(),
                status: 422,
            );
        }
        $data = $validator->validated();

        $status = Password::broker('users')->reset($data, function (User $user, string $password) use ($request): void {
            DB::transaction(function () use ($request, $user, $password): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                if (config('session.driver') === 'database') {
                    DB::connection(config('session.connection'))
                        ->table(config('session.table', 'sessions'))
                        ->where('user_id', $user->id)
                        ->delete();
                }

                ActivityLog::create([
                    'user_id' => $user->id,
                    'action' => 'user.password_reset_completed',
                    'subject_type' => 'User',
                    'subject_id' => $user->id,
                    'details' => ['method' => 'assisted'],
                    'created_at' => now(),
                ]);

                if ($request->user()?->is($user)) {
                    Auth::logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                }
            });

            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            return $this->resetFormResponse(
                token: $data['token'],
                email: $data['email'],
                errorMessage: trans($status),
                status: 422,
            );
        }

        return redirect()->route('login')->with('status', 'La contraseña se restableció. Inicia sesión con tu nueva contraseña.');
    }

    private function resetFormResponse(string $token = '', string $email = '', ?string $errorMessage = null, int $status = 200): Response
    {
        return response()
            ->view('auth.reset-password', compact('token', 'email', 'errorMessage'))
            ->setStatusCode($status)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private')
            ->header('Pragma', 'no-cache')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}

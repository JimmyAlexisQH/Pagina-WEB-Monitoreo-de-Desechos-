<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Notifications\PasswordResetLinkNotification;
use Illuminate\Auth\Passwords\ThrottledException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AdminUserController extends Controller
{
    public function index(): View
    {
        return view('admin.users', ['users' => User::orderBy('name')->get()]);
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        abort_if($request->user()->is($user), 422, 'No puedes cambiar tu propio rol.');
        $data = $request->validate(['role' => ['required', 'in:citizen,environmental_staff,admin']]);
        $previousRole = $user->role;
        $user->update(['role' => $data['role']]);
        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'user.role_changed',
            'subject_type' => 'User',
            'subject_id' => $user->id,
            'details' => ['from' => $previousRole, 'to' => $data['role']],
            'created_at' => now(),
        ]);

        return back()->with('status', 'Rol actualizado.');
    }

    public function createPasswordResetLink(Request $request, User $user): Response|RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin'), 403);

        try {
            $token = Password::broker('users')->createToken($user);
        } catch (ThrottledException) {
            return back()->withErrors(['password_reset' => 'Ya se generó un enlace hace poco. Espera un minuto antes de volver a intentarlo.']);
        }

        $expiresInMinutes = (int) config('auth.passwords.users.expire', 60);

        // A log/array mailer is not delivery. Never pass a reset URL to it.
        $mailer = config('mail.default');
        $emailDeliveryConfigured = is_string($mailer) && ! $this->usesNonDeliveringTransport($mailer);

        // Keep the one-time token in the URL fragment. Browsers do not send fragments
        // in HTTP requests, referrers, or ordinary web access logs.
        $path = route('password.reset', [], false);
        $fragment = http_build_query(['token' => $token, 'email' => $user->email]);
        $baseUrl = app()->environment('local', 'testing')
            ? $request->getSchemeAndHttpHost()
            : rtrim((string) config('app.url'), '/');
        $resetUrl = $baseUrl.$path.'#'.$fragment;

        if ($emailDeliveryConfigured) {
            try {
                Notification::route('mail', $user->email)->notify(new PasswordResetLinkNotification($resetUrl, $expiresInMinutes));
            } catch (\Throwable) {
                Password::broker('users')->deleteToken($user);

                return back()->withErrors(['password_reset' => 'No se pudo entregar el correo. No se generó un enlace para copiar; verifica el servicio de correo antes de reintentar.']);
            }

            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'user.password_reset_email_sent',
                'subject_type' => 'User',
                'subject_id' => $user->id,
                'details' => ['method' => 'email', 'expires_in_minutes' => $expiresInMinutes],
                'created_at' => now(),
            ]);

            return back()->with('status', 'Se enviaron instrucciones de restablecimiento al correo registrado.');
        }

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'user.password_reset_link_created',
            'subject_type' => 'User',
            'subject_id' => $user->id,
            'details' => ['method' => 'assisted', 'expires_in_minutes' => $expiresInMinutes],
            'created_at' => now(),
        ]);

        return response()
            ->view('admin.password-reset-link', [
                'targetName' => $user->name,
                'targetEmail' => $user->email,
                'resetUrl' => $resetUrl,
                'expiresInMinutes' => config('auth.passwords.users.expire', 60),
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private')
            ->header('Pragma', 'no-cache')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    private function usesNonDeliveringTransport(string $mailer, array $visited = []): bool
    {
        if (in_array($mailer, ['log', 'array'], true) || in_array($mailer, $visited, true)) {
            return true;
        }

        $settings = config("mail.mailers.{$mailer}");
        $transport = is_array($settings) ? ($settings['transport'] ?? null) : null;
        if (! is_string($transport)) {
            return true;
        }

        if (in_array($transport, ['failover', 'roundrobin'], true)) {
            $mailers = $settings['mailers'] ?? [];
            if (! is_array($mailers) || $mailers === []) {
                return true;
            }

            foreach ($mailers as $childMailer) {
                if (! is_string($childMailer) || $this->usesNonDeliveringTransport($childMailer, [...$visited, $mailer])) {
                    return true;
                }
            }
        }

        return false;
    }
}

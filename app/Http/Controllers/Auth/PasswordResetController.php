<?php

namespace App\Http\Controllers\Auth;

use App\Core\Tenancy\TenantContext;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function showForgotForm(): View
    {
        return view('auth.forgot-password', [
            'tenant' => app(TenantContext::class)->getTenant(),
        ]);
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = strtolower(trim($validated['email']));
        $tenant = app(TenantContext::class)->getTenant();

        $userQuery = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('status', 'active');

        if ($tenant) {
            $userQuery->where('tenant_id', $tenant->id);
        } else {
            $userQuery->whereNull('tenant_id')->where('is_super_admin', true);
        }

        $user = $userQuery->first();

        if ($user) {
            $plainToken = Str::random(64);

            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                [
                    'token' => Hash::make($plainToken),
                    'created_at' => now(),
                ]
            );

            $resetUrl = url('/reset-password/' . $plainToken . '?email=' . urlencode($user->email));
            $workspaceName = $tenant ? $tenant->name : config('app.name', 'EduCore');

            try {
                Mail::raw(
                    "Hello {$user->name},\n\nWe received a password reset request for your {$workspaceName} account.\n\nReset your password using the link below (valid for 60 minutes):\n{$resetUrl}\n\nIf you did not request this, you can safely ignore this email.",
                    function ($message) use ($user, $workspaceName) {
                        $message->to($user->email)
                            ->subject("Password Reset — {$workspaceName}");
                    }
                );
            } catch (\Throwable $e) {
                Log::warning('Password reset email dispatch failed.', [
                    'email' => $user->email,
                    'tenant_id' => $tenant?->id,
                    'exception' => $e->getMessage(),
                ]);
            }
        }

        // Always return generic message to prevent email enumeration
        return back()->with('status', __('sms.auth.reset_link_sent'));
    }

    public function showResetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
            'tenant' => app(TenantContext::class)->getTenant(),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $email = strtolower(trim($validated['email']));
        $tenant = app(TenantContext::class)->getTenant();

        $tokenRow = DB::table('password_reset_tokens')
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        if (!$tokenRow || !Hash::check($validated['token'], $tokenRow->token)) {
            return back()->withErrors(['email' => __('sms.auth.invalid_reset_token')])->withInput($request->only('email'));
        }

        if (Carbon::parse($tokenRow->created_at)->lt(now()->subMinutes(60))) {
            DB::table('password_reset_tokens')->where('email', $tokenRow->email)->delete();
            return back()->withErrors(['email' => __('sms.auth.expired_reset_token')])->withInput($request->only('email'));
        }

        $userQuery = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('status', 'active');

        if ($tenant) {
            $userQuery->where('tenant_id', $tenant->id);
        } else {
            $userQuery->whereNull('tenant_id')->where('is_super_admin', true);
        }

        $user = $userQuery->first();

        if (!$user) {
            return back()->withErrors(['email' => __('sms.auth.invalid_reset_token')])->withInput($request->only('email'));
        }

        $user->password = Hash::make($validated['password']);
        $user->must_change_password = false;
        $user->setRememberToken(Str::random(60));
        $user->save();

        DB::table('password_reset_tokens')->where('email', $tokenRow->email)->delete();

        return redirect()->route('login')->with('status', __('sms.auth.password_reset_success'));
    }
}

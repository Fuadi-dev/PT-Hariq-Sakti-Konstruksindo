<?php

namespace App\Http\Controllers\Order;

use App\Http\Controllers\Controller;
use App\Models\ClientAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ClientAuthController extends Controller
{
    public function login(): Response|RedirectResponse
    {
        if (Auth::guard('client')->check()) {
            return redirect()->route('order.dashboard');
        }

        return Inertia::render('Order/Login', [
            'google_enabled' => $this->googleConfigured(),
            'dev_login_enabled' => $this->devLoginEnabled(),
            'error' => session('order_error'),
        ]);
    }

    public function redirectToGoogle(Request $request): RedirectResponse
    {
        if (! $this->googleConfigured()) {
            return redirect()->route('order.login')->with('order_error', 'Login Google belum dikonfigurasi.');
        }

        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);

        $query = http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => config('services.google.redirect'),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]);

        return redirect('https://accounts.google.com/o/oauth2/v2/auth?' . $query);
    }

    public function handleGoogleCallback(Request $request): RedirectResponse
    {
        $fail = fn (string $msg) => redirect()->route('order.login')->with('order_error', $msg);

        $expected = $request->session()->pull('google_oauth_state');
        if ($request->filled('error') || ! $request->filled('code') || ! $expected || ! hash_equals($expected, (string) $request->query('state'))) {
            return $fail('Login Google dibatalkan atau tidak valid. Silakan coba lagi.');
        }

        $token = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'code' => $request->query('code'),
            'client_id' => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
            'redirect_uri' => config('services.google.redirect'),
            'grant_type' => 'authorization_code',
        ]);

        if (! $token->successful() || ! $token->json('access_token')) {
            return $fail('Gagal memverifikasi akun Google. Silakan coba lagi.');
        }

        $profile = Http::withToken($token->json('access_token'))
            ->get('https://www.googleapis.com/oauth2/v3/userinfo');

        if (! $profile->successful() || ! $profile->json('sub') || ! $profile->json('email')) {
            return $fail('Gagal mengambil data akun Google.');
        }

        if (! $profile->json('email_verified')) {
            return $fail('Email Google Anda belum terverifikasi.');
        }

        $account = ClientAccount::updateOrCreate(
            ['google_id' => $profile->json('sub')],
            [
                'name' => $profile->json('name') ?: $profile->json('email'),
                'email' => $profile->json('email'),
                'avatar' => $profile->json('picture'),
            ]
        );

        Auth::guard('client')->login($account, remember: true);
        $request->session()->regenerate();

        return redirect()->route('order.dashboard');
    }

    /** Login simulasi, HANYA aktif di environment local ketika Google belum dikonfigurasi. */
    public function devLogin(Request $request): RedirectResponse
    {
        abort_unless($this->devLoginEnabled(), 404);

        $account = ClientAccount::firstOrCreate(
            ['google_id' => 'dev-local-client'],
            ['name' => 'Klien Uji Coba', 'email' => 'klien.uji@example.test']
        );

        Auth::guard('client')->login($account);
        $request->session()->regenerate();

        return redirect()->route('order.dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('client')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('order.login');
    }

    private function googleConfigured(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    private function devLoginEnabled(): bool
    {
        return app()->environment('local') && ! $this->googleConfigured();
    }
}


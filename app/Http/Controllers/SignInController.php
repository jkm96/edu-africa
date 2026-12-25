<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Services\SignIn\SignInService;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class SignInController extends Controller
{
    public function create()
    {
        return Auth::guard('web')->check() ? redirect()->route('contribute.mine') : view('auth.sign-in');
    }

    public function store(Request $request, SignInService $signIn)
    {
        $data = $request->validate(
            ['email' => ['required', 'email', 'max:255'], 'nickname' => ['prohibited']],
            ['nickname.prohibited' => __('Leave the hidden field empty.')]
        );
        $result = $signIn->requestLink($data['email'], (string) $request->ip());

        return $result->failed()
            ? back()->withInput()->withErrors(['email' => $result->message])
            : back()->with('sent', $result->message);
    }

    /**
     * Opening the link changes nothing, because mail scanners open links too.
     */
    public function confirm(string $token)
    {
        return view('auth.sign-in-confirm', ['token' => $token]);
    }

    public function login(Request $request, string $token, SignInService $signIn)
    {
        $result = $signIn->useLink($token);

        if ($result->failed()) {
            return redirect()->route('contribute.sign-in')->withErrors(['email' => $result->message]);
        }

        // First drop the cookie of an earlier person on this device, or it would sign them in again later.
        Auth::guard('web')->logoutCurrentDevice();
        Auth::guard('web')->login($result->data, $request->boolean('remember'));
        $request->session()->regenerate();

        // Staff pages share the remembered address, and would lead a contributor to the staff sign-in page.
        $path = trim((string) parse_url((string) $request->session()->get('url.intended'), PHP_URL_PATH), '/');
        if (Str::is(['admin', 'admin/*'], $path)) {
            $request->session()->forget('url.intended');
        }

        return redirect()->intended(route('contribute.mine'));
    }

    public function destroy(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('contribute.home');
    }

    /**
     * A signed invitation leads to the normal password form, until a password is set.
     */
    public function invitation(Admin $admin)
    {
        abort_unless(! $admin->isDisabled() && $admin->password_set_at === null, 403);

        /** @var PasswordBroker $broker */
        $broker = Password::broker('admins');

        return redirect()->route('password.reset', [
            'token' => $broker->createToken($admin),
            'email' => $admin->email,
        ]);
    }

    /**
     * The admin's own recovery codes as a text file.
     */
    public function recoveryCodes(Request $request)
    {
        /** @var Admin $admin */
        $admin = $request->user();
        abort_unless($admin->hasEnabledTwoFactorAuthentication(), 404);

        $lines = [
            __('EduAfrika recovery codes for :email', ['email' => $admin->email]),
            __('Each code works once. Making new codes cancels these.'),
            '',
            ...$admin->recoveryCodes(),
        ];

        return response()->streamDownload(
            fn () => print (implode("\r\n", $lines)."\r\n"),
            'eduafrika-recovery-codes.txt',
            ['Content-Type' => 'text/plain; charset=UTF-8']
        );
    }
}

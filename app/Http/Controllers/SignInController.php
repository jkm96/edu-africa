<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\SignIn\SignInService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;

class SignInController extends Controller
{
    public function create()
    {
        return Auth::check() ? redirect()->route('contribute.mine') : view('auth.sign-in');
    }

    public function store(Request $request, SignInService $signIn)
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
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

        Auth::login($result->data);
        $request->session()->regenerate();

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
    public function invitation(User $user)
    {
        abort_unless($user->isStaff() && ! $user->isDisabled() && $user->password_set_at === null, 403);

        return redirect()->route('password.reset', [
            'token' => Password::broker()->createToken($user),
            'email' => $user->email,
        ]);
    }

    /**
     * The user's own recovery codes as a text file.
     */
    public function recoveryCodes(Request $request)
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->hasEnabledTwoFactorAuthentication(), 404);

        $lines = [
            __('EduAfrika recovery codes for :email', ['email' => $user->email]),
            __('Each code works once. Making new codes cancels these.'),
            '',
            ...$user->recoveryCodes(),
        ];

        return response()->streamDownload(
            fn () => print (implode("\r\n", $lines)."\r\n"),
            'eduafrika-recovery-codes.txt',
            ['Content-Type' => 'text/plain; charset=UTF-8']
        );
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Member;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

final class AccountAuthController
{
    public function signIn(Request $request, string $locale)
    {
        $copy = trans('accounts', [], $locale);
        $data = $request->validate([
            'identity' => ['required', Rule::in(['member', 'staff'])],
            'email' => 'required|email|max:254',
            'password' => 'required|string|max:1024',
        ], [
            'identity.*' => $copy['choose_identity'],
            'email.*' => $copy['invalid_email'],
            'password.*' => $copy['enter_password'],
        ]);
        $staff = $data['identity'] === 'staff';
        $guard = Auth::guard($staff ? 'web' : 'member');
        $email = $staff ? $data['email'] : mb_strtolower($data['email']);
        if ((!$staff && !self::supportedPassword($data['password'])) || !$guard->attempt(['email' => $email, 'password' => $data['password']])) {
            throw ValidationException::withMessages(['email' => $copy['bad_login']]);
        }
        Auth::guard($staff ? 'member' : 'web')->logout();
        $request->session()->regenerate();
        if ($staff) {
            $request->session()->forget('member_password');
            return redirect('/staff');
        }

        $request->session()->put('member_password', hash('sha256', $guard->user()->getAuthPassword()));
        $returnTo = $request->input('return_to');
        if (is_string($returnTo) && preg_match('~^/(en|bn)/services/[1-9][0-9]*(?:#(?:community-reviews|save-service))?$~D', $returnTo)) {
            return redirect($returnTo);
        }
        $intended = $request->session()->pull('url.intended');
        $parts = is_string($intended) ? parse_url($intended) : false;
        $path = $parts['path'] ?? '';
        if (preg_match('~^/(?:en|bn)/account/(?:verify/[0-9]+/[a-f0-9]{40}|confirm-email/[a-f0-9]{64})$~D', $path) && isset($parts['query'])) {
            return redirect($path.'?'.$parts['query']);
        }
        if (preg_match('~^/(?:en|bn)/account(?:/(?:saved-services|preferences|recommendations|reviews|reports(?:/[0-9]+)?|settings|delete))?$~D', $path)) {
            return redirect($path);
        }
        return redirect("/{$locale}/account");
    }

    public function register(Request $request, string $locale)
    {
        abort_if(Auth::guard('web')->check(), 403);
        $copy = trans('accounts', [], $locale);
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|max:254',
            'password' => self::passwordRules($copy),
        ], self::passwordMessages($copy) + [
            'name.*' => $copy['invalid_name'],
            'email.*' => $copy['invalid_email'],
        ]);
        try {
            $member = Member::create([
                'name' => $data['name'],
                'email' => mb_strtolower($data['email']),
                'password' => Hash::make($data['password']),
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => $copy['duplicate_email']]);
        }
        Auth::guard('member')->login($member);
        $request->session()->regenerate();
        $request->session()->put('member_password', hash('sha256', $member->getAuthPassword()));

        return redirect("/{$locale}/account")->with('status', $this->verificationStatus($member, $locale));
    }

    public function verify(Request $request, string $locale, string $id, string $hash)
    {
        $member = $request->user('member');
        if (!$request->hasValidRelativeSignature() || (string) $member->getKey() !== $id || !hash_equals(sha1($member->email), $hash)) {
            return response()->view('accounts.link-invalid', ['locale' => $locale, 'linkType' => 'email'], 403);
        }
        if (!$member->hasVerifiedEmail()) {
            $member->markEmailAsVerified();
        }
        return redirect("/{$locale}/account")->with('status', trans('accounts.verified', [], $locale));
    }

    public function resend(Request $request, string $locale)
    {
        $member = $request->user('member');
        $status = $member->hasVerifiedEmail()
            ? trans('accounts.verified', [], $locale)
            : $this->verificationStatus($member, $locale);
        $path = $request->input('from') === 'settings' ? '/account/settings' : '/account';
        return redirect("/{$locale}{$path}")->with('status', $status);
    }

    public function forgot(Request $request, string $locale)
    {
        $copy = trans('accounts', [], $locale);
        $data = $request->validate(['email' => 'required|email|max:254'], ['email.*' => $copy['invalid_email']]);
        try {
            Password::broker('members')->sendResetLink(['email' => mb_strtolower($data['email'])],
                function (Member $member, string $token) use ($locale, $copy) {
                    $path = route('member.password.reset', ['locale' => $locale, 'token' => $token, 'email' => $member->email], false);
                    self::sendLink($member->email, $copy['reset_title'], $copy['reset_message'], $path);
                });
        } catch (TransportExceptionInterface) {
            // Give the same response for existing and unknown email addresses.
        }
        return redirect("/{$locale}/forgot-password")->with('status', $copy['reset_sent']);
    }

    public function reset(Request $request, string $locale)
    {
        $copy = trans('accounts', [], $locale);
        $data = $request->validate([
            'email' => 'required|email|max:254',
            'token' => 'required|string|size:64',
            'password' => self::passwordRules($copy),
        ], self::passwordMessages($copy) + ['email.*' => $copy['invalid_email'], 'token.*' => $copy['invalid_reset']]);
        $data['email'] = mb_strtolower($data['email']);
        $status = DB::transaction(function () use ($data) {
            Member::where('email', $data['email'])->lockForUpdate()->first();
            return Password::broker('members')->reset($data, function (Member $member, string $password) {
                $member->forceFill([
                    'password' => Hash::make($password), 'remember_token' => null,
                    'pending_email' => null, 'pending_email_request' => null,
                ])->save();
            });
        });
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => $copy['invalid_reset']]);
        }
        return redirect("/{$locale}/sign-in")->with('status', $copy['password_changed']);
    }

    public function signOut(Request $request, string $locale)
    {
        Auth::guard('member')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect("/{$locale}");
    }

    private function verificationStatus(Member $member, string $locale): string
    {
        $copy = trans('accounts', [], $locale);
        $path = URL::temporarySignedRoute('member.verify', now()->addHour(), [
            'locale' => $locale, 'id' => $member->getKey(), 'hash' => sha1($member->email),
        ], absolute: false);
        try {
            self::sendLink($member->email, $copy['verify_email'], $copy['verification_message'], $path);
        } catch (TransportExceptionInterface) {
            return $copy['mail_unavailable'];
        }
        return $copy['verification_sent'];
    }

    public static function sendLink(string $to, string $subject, string $body, string $path): void
    {
        $url = rtrim(config('app.url'), '/').$path;
        $lang = str_starts_with($path, '/bn/') ? 'bn' : 'en';
        Mail::send(['html' => 'accounts.email', 'text' => 'accounts.email-plain'], compact('subject', 'body', 'url', 'lang'),
            fn ($message) => $message->to($to)->subject($subject));
    }

    public static function passwordRules(array $copy): array
    {
        return ['bail', 'required', 'string', 'min:12', 'confirmed', function ($attribute, $value, $fail) use ($copy) {
            if (str_contains($value, "\0")) {
                $fail($copy['password_length']);
            } elseif (strlen($value) > 72) {
                $fail($copy['password_too_long']);
            }
        }];
    }

    public static function currentPasswordRules(array $copy): array
    {
        return ['bail', 'required', 'string', function ($attribute, $value, $fail) use ($copy) {
            if (!self::supportedPassword($value)) {
                $fail($copy['bad_password']);
            }
        }, 'current_password:member'];
    }

    private static function supportedPassword(string $value): bool
    {
        return strlen($value) <= 72 && !str_contains($value, "\0");
    }

    public static function passwordMessages(array $copy): array
    {
        return [
            'password.confirmed' => $copy['password_mismatch'],
            'password.required' => $copy['password_length'],
            'password.min' => $copy['password_length'],
            'password.string' => $copy['password_length'],
        ];
    }
}

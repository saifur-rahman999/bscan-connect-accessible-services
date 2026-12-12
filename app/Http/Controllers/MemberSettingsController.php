<?php

namespace App\Http\Controllers;

use App\Models\Member;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

final class MemberSettingsController
{
    public function profile(Request $request, string $locale)
    {
        $copy = trans('accounts', [], $locale);
        $data = $request->validate(['name' => 'required|string|max:150'], ['name.*' => $copy['invalid_name']]);
        $request->user('member')->update($data);
        return redirect("/{$locale}/account/settings")->with('status', $copy['profile_saved']);
    }

    public function password(Request $request, string $locale)
    {
        $copy = trans('accounts', [], $locale);
        $request->session()->flash('settings_form', 'password');
        $data = $request->validate([
            'current_password' => 'required|string|max:1024|current_password:member',
            'password' => AccountAuthController::passwordRules($copy),
        ], AccountAuthController::passwordMessages($copy) + ['current_password.*' => $copy['bad_password']]);
        $member = $request->user('member');
        DB::transaction(function () use ($member, $data, $copy) {
            $current = $this->lockedMember($member, $copy);
            Password::broker('members')->deleteToken($current);
            $member->forceFill([
                'password' => Hash::make($data['password']), 'remember_token' => null,
                'pending_email' => null, 'pending_email_request' => null,
            ])->save();
        });
        $request->session()->regenerate();
        $request->session()->put('member_password', hash('sha256', $member->getAuthPassword()));
        return redirect("/{$locale}/account/settings")->with('status', $copy['password_updated']);
    }

    public function email(Request $request, string $locale)
    {
        $copy = trans('accounts', [], $locale);
        $request->session()->flash('settings_form', 'email');
        $data = $request->validate([
            'email' => 'required|email|max:254',
            'current_password' => 'required|string|max:1024|current_password:member',
        ], ['email.*' => $copy['invalid_email'], 'current_password.*' => $copy['bad_password']]);
        $email = mb_strtolower($data['email']);
        $member = $request->user('member');
        if (Member::where('email', $email)->exists()) {
            throw ValidationException::withMessages(['email' => $copy['email_cannot_change']]);
        }

        $nonce = bin2hex(random_bytes(32));
        DB::transaction(function () use ($member, $copy, $email, $nonce) {
            $this->lockedMember($member, $copy)->forceFill([
                'pending_email' => $email, 'pending_email_request' => hash('sha256', $nonce),
            ])->save();
        });
        $path = URL::temporarySignedRoute('member.email.confirm', now()->addHour(), [
            'locale' => $locale, 'token' => $nonce,
        ], absolute: false);
        try {
            AccountAuthController::sendLink($email, $copy['email_confirm_title'], $copy['email_confirm_message'], $path);
        } catch (TransportExceptionInterface) {
            return redirect("/{$locale}/account/settings")->with('status', $copy['mail_unavailable']);
        }
        return redirect("/{$locale}/account/settings")->with('status', $copy['email_confirmation_sent']);
    }

    public function confirmEmail(Request $request, string $locale, string $token)
    {
        $copy = trans('accounts', [], $locale);
        $member = $request->user('member');
        $requestHash = hash('sha256', $token);
        if (!$request->hasValidRelativeSignature() || !hash_equals($member->pending_email_request ?? '', $requestHash)) {
            return response()->view('accounts.link-invalid', ['locale' => $locale, 'linkType' => 'email'], 403);
        }
        if ($request->isMethod('get')) {
            return view('accounts.dashboard', [
                'locale' => $locale, 'member' => $member, 'accountPage' => 'settings',
                'confirmEmail' => $request->getRequestUri(), 'languagePath' => '/account/settings',
            ]);
        }

        try {
            DB::transaction(function () use ($member, $requestHash, $copy) {
                $current = $this->lockedMember($member, $copy);
                if (!hash_equals($current->pending_email_request ?? '', $requestHash)) {
                    throw ValidationException::withMessages(['email' => $copy['invalid_link']]);
                }
                Password::broker('members')->deleteToken($current);
                $current->forceFill([
                    'email' => $current->pending_email, 'email_verified_at' => now(),
                    'pending_email' => null, 'pending_email_request' => null,
                ])->save();
            });
        } catch (UniqueConstraintViolationException) {
            return redirect("/{$locale}/account/settings")->withErrors(['email' => $copy['email_cannot_change']]);
        }
        return redirect("/{$locale}/account/settings")->with('status', $copy['email_updated']);
    }

    private function lockedMember(Member $member, array $copy): Member
    {
        $current = Member::lockForUpdate()->findOrFail($member->id);
        if (!hash_equals($current->getAuthPassword(), $member->getAuthPassword())) {
            throw ValidationException::withMessages(['current_password' => $copy['bad_password']]);
        }
        return $current;
    }
}

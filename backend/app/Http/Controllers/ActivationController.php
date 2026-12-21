<?php

namespace App\Http\Controllers;

use App\Http\AccountPage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Hash, Mail, URL};
use Illuminate\Validation\ValidationException;

class ActivationController
{
    public function invite(Request $r, int $id)
    {
        abort_unless($r->user()->role === 'manager', 403);
        $user = User::whereIn('role', ['staff', 'technician'])->findOrFail($id);
        abort_unless($user->is_active && $user->email && !$user->password_hash, 409);
        $lang = AccountPage::language($r);
        $url = URL::temporarySignedRoute('employee.activate', now()->addDay(), ['id' => $id, 'lang' => $lang]);
        Mail::raw(trans('account.email.password', [], $lang).$url, fn ($message) =>
            $message->to($user->email)->subject(trans('account.email.employee', [], $lang)));

        return response()->json(['message' => 'Invitation sent']);
    }

    private function roles(Request $request): array
    {
        return $request->routeIs('customer.activate', 'customer.activate.submit') ? ['customer'] : ['staff', 'technician'];
    }

    private function invalidLink(Request $request)
    {
        abort_unless(AccountPage::wantsHtml($request), 403);
        $state = URL::hasCorrectSignature($request) ? 'inviteExpired' : 'invalid';
        return AccountPage::render($request, $state, 403);
    }

    public function form(Request $r, int $id)
    {
        if (!$r->hasValidSignature()) {
            return $this->invalidLink($r);
        }
        if (AccountPage::wantsHtml($r) && !User::whereIn('role', $this->roles($r))
            ->whereKey($id)->where('is_active', true)->whereNull('password_hash')->exists()) {
            return AccountPage::render($r, 'unavailable', 409);
        }

        // The browser submits to the current signed URL, including its original query string.
        return AccountPage::render($r, 'activate');
    }

    public function activate(Request $r, int $id)
    {
        if (!$r->hasValidSignature()) {
            return $this->invalidLink($r);
        }
        $html = AccountPage::wantsHtml($r);
        try {
            $data = $r->validate(['password' => 'required|string|min:8|confirmed']);
        } catch (ValidationException $error) {
            if (!$html) {
                throw $error;
            }
            return AccountPage::render($r, 'activate', 422, true);
        }

        $activated = DB::transaction(function () use ($id, $data, $r) {
            $user = User::whereIn('role', $this->roles($r))->lockForUpdate()->findOrFail($id);
            if (!$user->is_active || $user->password_hash) {
                return false;
            }
            $user->update(['password_hash' => Hash::make($data['password']), 'email_verified_at' => now()]);
            return true;
        });
        if ($html) {
            return $activated ? AccountPage::render($r, 'activated') : AccountPage::render($r, 'unavailable', 409);
        }
        abort_unless($activated, 409);
        return response()->json(['message' => 'Account activated']);
    }
}

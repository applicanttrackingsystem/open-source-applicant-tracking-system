<?php

namespace App\Http\Middleware;

use App\Models\Account;
use App\Support\DisplayPreferences;
use App\Support\MailSettings;
use Closure;
use Filament\Support\Facades\FilamentTimezone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SetAccountContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        // Signed-out pages, such as "forgot password", use the only account there is.
        MailSettings::apply($user?->account ?? (Account::query()->count() === 1 ? Account::query()->first() : null));

        if ($timezone = DisplayPreferences::get('timezone')) {
            FilamentTimezone::set($timezone);
        }

        if ($user && $user->account_id) {
            $account = $user->account;

            if ($account) {
                config(['app.timezone' => $account->timezone ?: config('app.timezone')]);
                date_default_timezone_set(config('app.timezone'));
                app()->setLocale($account->locale ?: config('app.locale'));
            }
        }

        return $next($request);
    }
}

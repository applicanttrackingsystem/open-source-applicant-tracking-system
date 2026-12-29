<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Remembers the last record pages a user opened (kept in the session) so the
 * top bar can offer them under "Recently visited".
 */
class TrackRecentVisits
{
    public const SESSION_KEY = 'recent_visits';

    public const LIMIT = 8;

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->isMethod('GET') && ! $request->header('X-Livewire') && $response->isSuccessful()) {
            $this->remember($request);
        }

        return $response;
    }

    private function remember(Request $request): void
    {
        $action = $request->route()?->getActionName();

        if (! is_string($action) || ! class_exists($action) || ! is_subclass_of($action, ViewRecord::class)) {
            return;
        }

        $resource = $action::getResource();
        $record = $resource::getModel()::query()->find($request->route('record'));

        if (! $record) {
            return;
        }

        $url = $request->url();

        $visits = collect($request->session()->get(self::SESSION_KEY, []))
            ->reject(fn (array $visit) => $visit['url'] === $url)
            ->prepend([
                'url' => $url,
                'type' => $resource::getModelLabel(),
                'label' => (string) $resource::getRecordTitle($record),
            ])
            ->take(self::LIMIT)
            ->values()
            ->all();

        $request->session()->put(self::SESSION_KEY, $visits);
    }
}

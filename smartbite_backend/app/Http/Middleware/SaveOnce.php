<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class SaveOnce
{
    /**
     * Stops the same order, payment or stock entry from being saved twice on a slow connection.
     * The app sends an id with every save. When the same id comes again, the first answer is sent back.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $id = $request->header('X-Request-Id');
        if (! $id || $request->isMethod('GET')) {
            return $next($request);
        }

        $key = 'save-once:'.sha1($request->user()->getAuthIdentifier().' '.$request->path().' '.$id);

        try {
            // The lock makes the second request wait while the first one is still saving.
            return Cache::lock("$key:lock", 60)->block(25, function () use ($request, $next, $key) {
                if ($first = Cache::get($key)) {
                    return response($first['body'], $first['status'], ['Content-Type' => 'application/json']);
                }

                $response = $next($request);
                if ($response->isSuccessful()) {
                    // The entry is already saved here, so a cache problem must not turn it into an error.
                    rescue(fn () => $this->remember($key, $response));
                }

                return $response;
            });
        } catch (LockTimeoutException) {
            return response()->json(['message' => 'This is still being saved. Please try again in a moment.'], 503);
        }
    }

    // Keeps the answer for 10 minutes, and now and then clears the old ones.
    private function remember(string $key, Response $response): void
    {
        Cache::put($key, ['body' => $response->getContent(), 'status' => $response->getStatusCode()], now()->addMinutes(10));

        if (config('cache.default') === 'database' && random_int(1, 50) === 1) {
            DB::table('cache')->where('expiration', '<', time())->delete();
        }
    }
}

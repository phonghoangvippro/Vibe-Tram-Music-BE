<?php

namespace App\Services\Audius;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Throwable;
use RuntimeException;

class AudiusApi
{
    public function get(string $path, array $query = []): array
    {
        $query['app_name'] = config('audius.app_name');
        ksort($query);
        $cacheKey = 'audius:'.sha1(ltrim($path, '/').'?'.http_build_query($query));
        $freshKey = $cacheKey.':fresh';
        $staleKey = $cacheKey.':stale';

        if (is_array($cached = Cache::get($freshKey))) {
            return $cached;
        }

        try {
            $response = $this->client()->get(ltrim($path, '/'), $query);
            $data = $response->throw()->json() ?? [];
            Cache::put($freshKey, $data, now()->addMinutes(15));
            Cache::put($staleKey, $data, now()->addDays(7));
            return $data;
        } catch (Throwable $exception) {
            if (is_array($stale = Cache::get($staleKey))) {
                return $stale;
            }

            throw new RuntimeException(
                $exception instanceof RequestException
                    ? data_get($exception->response?->json(), 'message', 'Audius API không khả dụng.')
                    : 'Audius đang phản hồi chậm. Vui lòng thử lại.',
                $exception instanceof RequestException
                    ? $exception->response?->status() ?? 503
                    : 503,
                $exception,
            );
        }
    }

    public function streamUrl(string $trackId): string
    {
        return rtrim(config('audius.url'), '/').'/tracks/'.$trackId.'/stream?'.http_build_query([
            'app_name' => config('audius.app_name'),
        ]);
    }

    private function client(): PendingRequest
    {
        $request = Http::baseUrl(config('audius.url'))
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(config('audius.timeout'))
            ->retry(2, 400, throw: false);

        return config('audius.api_key')
            ? $request->withToken(config('audius.api_key'))
            : $request;
    }
}

<?php

namespace JustBetter\StatamicTurnstile;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Statamic\Facades\Site as SiteFacade;
use Statamic\Sites\Site;

class Turnstile
{
    public function isActive(?Site $site = null): bool
    {
        return config('justbetter.turnstile.enabled') == true
            && $this->siteKey($site) !== ''
            && $this->secretKey($site) !== '';
    }

    public function siteKey(?Site $site = null): string
    {
        return $this->key('site_key', $site);
    }

    public function language(?Site $site = null): string
    {
        return ($site ?? $this->currentSite())->lang();
    }

    public function submissionSite(): Site
    {
        /** @var Site */
        return SiteFacade::findByUrl(URL::previous()) ?? SiteFacade::default();
    }

    public function verify(?string $token, ?string $ip = null, ?string $hostname = null, ?Site $site = null): bool
    {
        if ($token === null || $token === '') {
            return false;
        }

        try {
            $response = Http::asForm()
                ->timeout($this->intConfig('justbetter.turnstile.timeout', 5))
                ->post($this->stringConfig('justbetter.turnstile.verify_url'), array_filter([
                    'secret' => $this->secretKey($site),
                    'response' => $token,
                    'remoteip' => $ip,
                ]));
        } catch (ConnectionException $exception) {
            return $this->unreachable($exception->getMessage());
        }

        if (! $response->successful()) {
            return $this->unreachable('HTTP '.$response->status());
        }

        if ($response->json('success') !== true) {
            Log::info('Turnstile verification failed.', [
                'error-codes' => $response->json('error-codes', []),
            ]);

            return false;
        }

        $verifiedHostname = $response->json('hostname');

        if (config('justbetter.turnstile.check_hostname') == true && $hostname !== null && is_string($verifiedHostname) && $verifiedHostname !== $hostname) {
            Log::info('Turnstile hostname mismatch.', [
                'expected' => $hostname,
                'actual' => $verifiedHostname,
            ]);

            return false;
        }

        return true;
    }

    protected function secretKey(?Site $site = null): string
    {
        return $this->key('secret_key', $site);
    }

    protected function key(string $key, ?Site $site): string
    {
        $overrides = config('justbetter.turnstile.sites.'.($site ?? $this->currentSite())->handle());

        if (is_array($overrides) && array_key_exists($key, $overrides)) {
            return is_string($overrides[$key]) ? $overrides[$key] : '';
        }

        return $this->stringConfig('justbetter.turnstile.'.$key);
    }

    protected function currentSite(): Site
    {
        /** @var Site */
        return SiteFacade::current();
    }

    protected function unreachable(string $reason): bool
    {
        $failOpen = config('justbetter.turnstile.fail_open') == true;

        Log::warning('Turnstile verification could not be completed.', [
            'reason' => $reason,
            'fail_open' => $failOpen,
        ]);

        return $failOpen;
    }

    protected function stringConfig(string $key): string
    {
        $value = config($key);

        return is_string($value) ? $value : '';
    }

    protected function intConfig(string $key, int $default): int
    {
        $value = config($key);

        return is_numeric($value) ? (int) $value : $default;
    }
}

<?php

namespace JustBetter\StatamicTurnstile\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use JustBetter\StatamicTurnstile\Turnstile;
use Statamic\Sites\Site;

class ValidTurnstileToken implements ValidationRule
{
    public function __construct(
        protected ?Site $site = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $request = request();
        $turnstile = app(Turnstile::class);

        $isValid = $turnstile->verify(
            is_string($value) ? $value : null,
            $request->ip(),
            $request->getHost(),
            $this->site ?? $turnstile->submissionSite(),
        );

        if (! $isValid) {
            $fail('statamic-turnstile::messages.failed')->translate();
        }
    }
}

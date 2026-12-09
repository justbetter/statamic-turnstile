<?php

namespace JustBetter\StatamicTurnstile\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use JustBetter\StatamicTurnstile\Turnstile;
use Statamic\Sites\Site;

class ValidTurnstileToken implements ValidationRule
{
    // Implicit, so the rule also runs on an empty token despite the "nullable" rule Statamic adds.
    public bool $implicit = true;

    public function __construct(
        protected ?Site $site = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            $fail('statamic-turnstile::messages.missing')->translate();

            return;
        }

        $request = request();
        $turnstile = app(Turnstile::class);

        $isValid = $turnstile->verify(
            $value,
            $request->ip(),
            $request->getHost(),
            $this->site ?? $turnstile->submissionSite(),
        );

        if (! $isValid) {
            $fail('statamic-turnstile::messages.failed')->translate();
        }
    }
}

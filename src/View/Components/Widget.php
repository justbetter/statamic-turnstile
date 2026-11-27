<?php

namespace JustBetter\StatamicTurnstile\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use JustBetter\StatamicTurnstile\Turnstile;

class Widget extends Component
{
    public function __construct(
        public string $handle = 'turnstile',
        public ?string $theme = null,
        public ?string $size = null,
        public ?string $appearance = null,
        public ?string $language = null,
    ) {}

    public function shouldRender(): bool
    {
        return app(Turnstile::class)->isActive();
    }

    public function render(): View
    {
        return $this->view('statamic-turnstile::widget', [
            'options' => array_filter([
                'sitekey' => app(Turnstile::class)->siteKey(),
                'responseFieldName' => $this->handle,
                'theme' => $this->theme,
                'size' => $this->size,
                'appearance' => $this->appearance,
                'language' => $this->language ?? app(Turnstile::class)->language(),
            ]),
        ]);
    }
}

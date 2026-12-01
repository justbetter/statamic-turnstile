<?php

namespace JustBetter\StatamicTurnstile\Tests;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use JustBetter\StatamicTurnstile\Fieldtypes\Turnstile as TurnstileFieldtype;
use JustBetter\StatamicTurnstile\Rules\ValidTurnstileToken;
use JustBetter\StatamicTurnstile\Turnstile;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Facades\Site as SiteFacade;
use Statamic\Sites\Site;

class MultisiteTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        SiteFacade::setSites([
            'en' => ['name' => 'English', 'url' => 'http://localhost/', 'locale' => 'en_US'],
            'nl' => ['name' => 'Dutch', 'url' => 'http://localhost/nl/', 'locale' => 'nl_NL'],
            'de' => ['name' => 'German', 'url' => 'http://localhost/de/', 'locale' => 'de_DE'],
        ]);

        config()->set('justbetter.turnstile.sites', [
            'nl' => ['site_key' => 'nl-site-key', 'secret_key' => 'nl-secret-key'],
            'de' => ['site_key' => '', 'secret_key' => ''],
        ]);
    }

    protected function site(string $handle): Site
    {
        /** @var Site */
        return SiteFacade::get($handle);
    }

    #[Test]
    public function it_uses_the_keys_of_the_site(): void
    {
        $turnstile = app(Turnstile::class);

        $this->assertSame('test-site-key', $turnstile->siteKey($this->site('en')));
        $this->assertSame('nl-site-key', $turnstile->siteKey($this->site('nl')));
        $this->assertTrue($turnstile->isActive($this->site('nl')));
        $this->assertFalse($turnstile->isActive($this->site('de')));
    }

    #[Test]
    public function it_falls_back_to_the_global_keys(): void
    {
        config()->set('justbetter.turnstile.sites.nl', ['site_key' => 'nl-site-key']);

        $turnstile = app(Turnstile::class);

        $this->assertSame('nl-site-key', $turnstile->siteKey($this->site('nl')));
        $this->assertTrue($turnstile->isActive($this->site('nl')));
    }

    #[Test]
    public function it_renders_the_site_key_of_the_current_site(): void
    {
        SiteFacade::setCurrent('nl');

        $this->assertStringContainsString('data-sitekey="nl-site-key"', Blade::render('<x-turnstile::widget />'));

        SiteFacade::setCurrent('de');

        $this->assertSame('', trim(Blade::render('<x-turnstile::widget />')));
    }

    #[Test]
    public function it_renders_the_widget_in_the_language_of_the_current_site(): void
    {
        SiteFacade::setCurrent('nl');

        $this->assertStringContainsString('data-language="nl"', Blade::render('<x-turnstile::widget />'));
        $this->assertSame('de', app(Turnstile::class)->language($this->site('de')));
    }

    #[Test]
    public function it_resolves_the_submission_site_from_the_referer(): void
    {
        $turnstile = app(Turnstile::class);

        request()->headers->set('referer', 'http://localhost/nl/contact');
        $this->assertSame('nl', $turnstile->submissionSite()->handle());

        request()->headers->remove('referer');
        $this->assertSame('en', $turnstile->submissionSite()->handle());
    }

    #[Test]
    public function it_verifies_the_token_with_the_secret_of_the_submission_site(): void
    {
        request()->headers->set('referer', 'http://localhost/nl/contact');
        Http::fake(['*' => Http::response(['success' => true])]);

        $validator = Validator::make(['turnstile' => 'token'], ['turnstile' => [new ValidTurnstileToken]]);

        $this->assertTrue($validator->passes());
        Http::assertSent(fn (Request $request): bool => $request['secret'] === 'nl-secret-key');
    }

    #[Test]
    public function it_has_no_rules_for_a_site_without_keys(): void
    {
        request()->headers->set('referer', 'http://localhost/de/contact');

        $this->assertSame([], (new TurnstileFieldtype)->rules());
    }
}

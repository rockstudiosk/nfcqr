<?php

declare(strict_types=1);

namespace App\Service\Locale;

use Symfony\Component\HttpFoundation\Request;

class ResolveLocaleFromRequest
{
    /**
     * @param array<string, string> $availableLocales locale code => native name
     * @param array<string, string> $localeCountries  country code => locale
     */
    public function __construct(
        private readonly array $availableLocales,
        private readonly array $localeCountries,
        private readonly string $defaultLocale = 'en',
    ) {
    }

    /**
     * @return array{locale: string, country: string|null, source: string}
     */
    public function __invoke(Request $request): array
    {
        $available = array_keys($this->availableLocales);
        $country = $this->countryCode($request);

        if ($country !== null) {
            $mapped = $this->localeCountries[$country] ?? null;

            if (is_string($mapped) && in_array($mapped, $available, true)) {
                return ['locale' => $mapped, 'country' => $country, 'source' => 'ip'];
            }
        }

        $fromHeader = $this->fromAcceptLanguage($request, $available);

        if ($fromHeader !== null) {
            return ['locale' => $fromHeader, 'country' => $country, 'source' => 'accept_language'];
        }

        return ['locale' => $this->defaultLocale, 'country' => $country, 'source' => 'default'];
    }

    private function countryCode(Request $request): ?string
    {
        $header = $request->headers->get('CF-IPCountry');

        if (!is_string($header) || $header === '' || $header === 'XX') {
            return null;
        }

        return strtoupper($header);
    }

    /**
     * @param list<string> $available
     */
    private function fromAcceptLanguage(Request $request, array $available): ?string
    {
        $header = $request->headers->get('Accept-Language');

        if (!is_string($header) || $header === '') {
            return null;
        }

        foreach (explode(',', $header) as $part) {
            $tag = strtolower(trim(explode(';', $part)[0]));
            $primary = explode('-', $tag)[0];

            if (in_array($primary, $available, true)) {
                return $primary;
            }
        }

        return null;
    }
}

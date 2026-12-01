<?php

namespace App\Tests\Functional;

class SecurityHeadersTest extends FunctionalTestCase
{
    public function testEveryPageCarriesTheSecurityHeaders(): void
    {
        $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('X-Content-Type-Options', 'nosniff');
        self::assertResponseHeaderSame('X-Frame-Options', 'DENY');
        self::assertResponseHeaderSame('Referrer-Policy', 'strict-origin-when-cross-origin');
        self::assertResponseHasHeader('Permissions-Policy');
    }

    public function testThePolicyForbidsInlineScriptsExceptTheOnesWithTheNonce(): void
    {
        $crawler = $this->client->request('GET', '/');
        $policy = (string) $this->client->getResponse()->headers->get('Content-Security-Policy');

        self::assertStringContainsString("default-src 'self'", $policy);
        self::assertStringContainsString("object-src 'none'", $policy);
        self::assertStringContainsString("form-action 'self'", $policy);
        self::assertStringContainsString("frame-ancestors 'none'", $policy);
        self::assertStringNotContainsString('unsafe-inline', $policy);
        self::assertStringNotContainsString('unsafe-eval', $policy);

        self::assertMatchesRegularExpression("/script-src 'self' 'nonce-([A-Za-z0-9+\/=]+)'/", $policy);
        preg_match("/'nonce-([^']+)'/", $policy, $match);

        // Every inline script of the page carries the nonce of the header.
        $inlineScripts = $crawler->filter('script:not([src])');
        self::assertGreaterThan(0, $inlineScripts->count());
        foreach ($inlineScripts as $script) {
            self::assertSame($match[1], $script->getAttribute('nonce'));
        }
    }

    public function testTheNonceChangesAtEveryRequest(): void
    {
        $this->client->request('GET', '/');
        $first = $this->client->getResponse()->headers->get('Content-Security-Policy');

        $this->client->request('GET', '/');
        $second = $this->client->getResponse()->headers->get('Content-Security-Policy');

        self::assertNotSame($first, $second);
    }

    public function testHttpsResponsesAskTheBrowserToStayOnHttps(): void
    {
        $this->client->request('GET', '/', server: ['HTTPS' => 'on']);

        self::assertResponseHeaderSame('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    /** Information leak: with debug off, an error shows no trace and no version. */
    public function testAnUnknownAddressGivesTheCustom404Page(): void
    {
        static::ensureKernelShutdown();
        $client = static::createClient(['debug' => false]);
        $client->request('GET', '/no-such-page');

        self::assertResponseStatusCodeSame(404);
        self::assertSelectorTextContains('h1', 'This page does not exist');

        $html = (string) $client->getResponse()->getContent();
        self::assertStringNotContainsString('Symfony', $html);
        self::assertStringNotContainsString('Exception', $html);
    }
}

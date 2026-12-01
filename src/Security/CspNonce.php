<?php

namespace App\Security;

use Symfony\Contracts\Service\ResetInterface;

/**
 * A random value created once per request. The Content-Security-Policy header
 * announces it and the page puts it on its own <script> tags. A script injected
 * by an attacker does not know the value, so the browser refuses to run it.
 */
final class CspNonce implements ResetInterface
{
    private ?string $value = null;

    public function get(): string
    {
        return $this->value ??= base64_encode(random_bytes(18));
    }

    /** Called by Symfony between two requests handled by the same process. */
    public function reset(): void
    {
        $this->value = null;
    }
}

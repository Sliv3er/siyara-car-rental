<?php

namespace App\EventSubscriber;

use App\Security\CspNonce;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Adds the security headers to every page of the site.
 */
final class SecurityHeadersSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly CspNonce $nonce)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::RESPONSE => 'onResponse'];
    }

    public function onResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $headers = $event->getResponse()->headers;

        // The Symfony profiler (dev only) writes inline styles on its own pages.
        if (!preg_match('#^/(_profiler|_wdt)(/|$)#', $request->getPathInfo())) {
            $headers->set('Content-Security-Policy', $this->contentSecurityPolicy());
        }

        // The browser must not guess a file type different from the declared one.
        $headers->set('X-Content-Type-Options', 'nosniff');
        // The site cannot be shown inside a frame of another site (clickjacking).
        $headers->set('X-Frame-Options', 'DENY');
        // Other sites receive the domain only, never the full address of a page.
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        // Browser features the site never uses.
        $headers->set('Permissions-Policy', 'camera=(), geolocation=(), microphone=()');

        if ($request->isSecure()) {
            // Once seen over HTTPS, the browser refuses plain HTTP for one year.
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // Do not announce the PHP version.
        if (!headers_sent()) {
            header_remove('X-Powered-By');
        }
    }

    private function contentSecurityPolicy(): string
    {
        return implode('; ', [
            "default-src 'self'",
            // Scripts: files of the site, plus inline tags that carry the nonce of this request.
            "script-src 'self' 'nonce-".$this->nonce->get()."'",
            // Styles: files of the site and the Google Fonts stylesheet. No inline styles.
            "style-src 'self' https://fonts.googleapis.com",
            "font-src 'self' https://fonts.gstatic.com",
            // data: is needed by the icons that Bootstrap embeds in its stylesheet.
            "img-src 'self' data:",
            "connect-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            // Forms can only be sent to the site itself.
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);
    }
}

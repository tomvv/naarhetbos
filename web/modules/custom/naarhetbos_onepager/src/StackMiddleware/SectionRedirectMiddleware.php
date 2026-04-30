<?php

declare(strict_types=1);

namespace Drupal\onepager\StackMiddleware;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\HttpKernelInterface;

/**
 * Redirects direct visits to onepager section aliases to the front + hash.
 *
 * Runs ahead of the page-cache middleware so cached page responses for these
 * paths are bypassed.
 */
final class SectionRedirectMiddleware implements HttpKernelInterface {

  /**
   * Path aliases that should resolve to a section on the onepager.
   */
  private const SECTION_ALIASES = [
    '/over',
    '/bosbaden',
    '/workshops',
    '/contact',
  ];

  public function __construct(private readonly HttpKernelInterface $httpKernel) {}

  public function handle(Request $request, int $type = self::MAIN_REQUEST, bool $catch = TRUE): Response {
    if ($type === self::MAIN_REQUEST && $request->isMethodSafe()) {
      $path = rtrim($request->getPathInfo(), '/');
      if (in_array($path, self::SECTION_ALIASES, TRUE)) {
        return new RedirectResponse('/#' . ltrim($path, '/'), 302);
      }
    }
    return $this->httpKernel->handle($request, $type, $catch);
  }

}

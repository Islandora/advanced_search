<?php

namespace Drupal\advanced_search\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Lets Facets 3 see the active facets when a view is refreshed with AJAX.
 *
 * For an AJAX request, Facets 3 reads the active filters ("f[]") from the
 * POST body only. Current Drupal core sends the Views AJAX refresh as a GET
 * request, so the filters in the query string are ignored and the view comes
 * back unfiltered. Copy the query string into the (empty) body for that
 * request so both Facets 2 and Facets 3 find the filters.
 */
class ViewsAjaxFacetsSubscriber implements EventSubscriberInterface {

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    // After the router (priority 32), so the route name is known.
    $events[KernelEvents::REQUEST][] = ['onRequest', 30];
    return $events;
  }

  /**
   * Mirrors the query string into the body of a views AJAX GET request.
   */
  public function onRequest(RequestEvent $event): void {
    $request = $event->getRequest();
    if (
      $event->isMainRequest()
      && $request->attributes->get('_route') === 'views.ajax'
      && $request->isMethod('GET')
      && $request->isXmlHttpRequest()
      && $request->request->count() === 0
    ) {
      $request->request->replace($request->query->all());
    }
  }

}

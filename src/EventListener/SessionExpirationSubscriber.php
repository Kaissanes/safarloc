<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class SessionExpirationSubscriber implements EventSubscriberInterface
{
    private $tokenStorage;
    private $urlGenerator;
    private $timeout;

    public function __construct(
        TokenStorageInterface $tokenStorage,
        UrlGeneratorInterface $urlGenerator,
        int $sessionTimeout = 600
    ) {
        $this->tokenStorage = $tokenStorage;
        $this->urlGenerator = $urlGenerator;
        $this->timeout = $sessionTimeout;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 10],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        
        if (!$request->hasSession()) {
            return;
        }

        $session = $request->getSession();
        $token = $this->tokenStorage->getToken();
        
        if (!$token || !is_object($token->getUser())) {
            return;
        }

        if ($this->isPublicRoute($request)) {
            return;
        }

        $lastUsed = $session->getMetadataBag()->getLastUsed();
        if ($lastUsed && (time() - $lastUsed) > $this->timeout) {
            $this->expireSession($event, $session);
        }
    }

    private function isPublicRoute($request): bool
    {
        $route = $request->attributes->get('_route');
        
        $publicRoutes = [
            'app_login', 'app_register', 'app_forgot_password', 'app_reset_password',
            'google_auth', 'google_auth_callback', 'app_site', 'app_contact',
            'app_contact_submit', 'app_apropos', 'app_juridique', 'app_vehicule_location',
            'debug_google_config'
        ];

        return in_array($route, $publicRoutes) || $route === null;
    }

    private function expireSession(RequestEvent $event, $session): void
    {
        $this->tokenStorage->setToken(null);
        $session->invalidate();
        
        $session->getFlashBag()->add('warning', 'Votre session a expiré après 10 minutes d\'inactivité. Veuillez vous reconnecter.');
        
        $event->setResponse(new RedirectResponse($this->urlGenerator->generate('app_login')));
    }
}
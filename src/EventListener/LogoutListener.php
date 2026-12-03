<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Event\LogoutEvent;

// Al cerrar sesión, llevar al login en vez de a la portada
final class LogoutListener
{
    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
    ) {
    }

    #[AsEventListener]
    public function onLogout(LogoutEvent $event): void
    {
        $event->setResponse(new RedirectResponse($this->urlGenerator->generate('app_login')));
    }
}

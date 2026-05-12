<?php

namespace App\Security;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class LoginListener implements EventSubscriberInterface
{
    public function __construct(
        private RouterInterface $router,
        private RequestStack $requestStack,
        private TokenStorageInterface $tokenStorage
    ) {}

    public static function getSubscribedEvents()
    {
        return [LoginSuccessEvent::class => 'onLogin'];
    }

    public function onLogin(LoginSuccessEvent $event)
{
    $user = $event->getUser();
    
    // Ignorer les connexions Google OAuth
    $request = $event->getRequest();
    if ($request->attributes->get('_route') === 'connect_google_check') {
        return; // Ne pas bloquer les connexions Google
    }
    
    if (method_exists($user, 'isActive') && $user->isActive() === false) {
        $session = $this->requestStack->getSession();
        
        $session->set('banned_user', [
            'email' => $user->getEmail(),
            'reason' => 'Compte desactive',
            'banned_until' => 'indetermine',
            'remaining_time' => null
        ]);

        $event->setResponse(
            new RedirectResponse($this->router->generate('app_login', ['banned' => 1]))
        );
    }
}
}

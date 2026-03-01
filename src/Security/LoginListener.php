<?php

namespace App\Security;

use App\Entity\User;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\HttpFoundation\RequestStack;

class LoginListener implements EventSubscriberInterface
{
    public function __construct(
        private readonly RouterInterface $router,
        private readonly RequestStack $requestStack,
        // private readonly TokenStorageInterface $tokenStorage // Supprimé car non utilisé
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [LoginSuccessEvent::class => 'onLogin'];
    }

    public function onLogin(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();
        
        // Vérifier que l'utilisateur est bien une instance de notre entité User
        if (!$user instanceof User) {
            return; // Ignorer les autres types d'utilisateurs (comme OAuth)
        }
        
        // Ignorer les connexions Google OAuth
        $request = $event->getRequest();
        if ($request->attributes->get('_route') === 'connect_google_check') {
            return; // Ne pas bloquer les connexions Google
        }
        
        if ($user->isBanned()) {
            $activeBan = $user->getActiveBan();
            
            // Vérifier que le bannissement existe
            if (!$activeBan instanceof \App\Entity\Ban) {
                return;
            }
            
            $session = $this->requestStack->getSession();
            
            $bannedUntil = $activeBan->getBannedUntil();
            $session->set('banned_user', [
                'email' => $user->getEmail(),
                'reason' => $activeBan->getReason() ?? 'Aucune raison spécifiée',
                'banned_until' => $bannedUntil instanceof \DateTimeInterface ? $bannedUntil->format('d/m/Y H:i') : 'Date inconnue',
                'remaining_time' => $user->getBanRemainingTime()
            ]);

            $event->setResponse(
                new RedirectResponse($this->router->generate('app_login', ['banned' => 1]))
            );
        }
    }
}
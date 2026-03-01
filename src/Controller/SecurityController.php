<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

class SecurityController extends AbstractController
{
    #[Route(path: '/login', name: 'app_login')]
    #[Route(path: '/login', name: 'app_login')]
public function login(AuthenticationUtils $authenticationUtils, Request $request, SessionInterface $session): Response
{
    // Vérifier d'abord si l'utilisateur est banni via la session
    $bannedInfo = null;
    if ($request->query->get('banned') && $session->has('banned_user')) {
        $bannedInfo = $session->get('banned_user');
    }

    // Si on a des infos de ban, ne pas rediriger vers home (même si getUser() n'est pas null)
    // Cela permet d'afficher le modal de ban
    if (!$bannedInfo && $this->getUser()) {
        return $this->redirectToRoute('app_home');
    }

    $error = $authenticationUtils->getLastAuthenticationError();
    $lastUsername = $authenticationUtils->getLastUsername();

    return $this->render('security/login.html.twig', [
        'last_username' => $lastUsername,
        'error' => $error,
        'banned_info' => $bannedInfo,
    ]);
}

    #[Route(path: '/logout', name: 'app_logout')]
    public function logout(): void
    {
        throw new \LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
    }

    #[Route('/clear-banned-session', name: 'app_clear_banned_session')]
    public function clearBannedSession(SessionInterface $session): Response
    {
        $session->remove('banned_user');
        // Invalider la session utilisateur pour forcer la déconnexion
        $session->invalidate();
        return $this->redirectToRoute('app_login');
    }
}
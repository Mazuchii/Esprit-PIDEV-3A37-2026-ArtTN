<?php

namespace App\Security;

use App\Entity\User;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class ActiveUserChecker implements UserCheckerInterface
{
    public function __construct(private RequestStack $requestStack)
    {
    }

    public function checkPreAuth(UserInterface $user): void
    {
        $this->checkUser($user);
    }

    public function checkPostAuth(UserInterface $user): void
    {
        $this->checkUser($user);
    }

    public function checkUser(UserInterface $user): void
    {
        if (!$user instanceof User || $user->isActive() !== false) {
            return;
        }

        $this->requestStack->getSession()->set('banned_user', [
            'email' => $user->getEmail(),
            'reason' => 'Compte desactive',
            'banned_until' => 'indetermine',
            'remaining_time' => null,
        ]);

        throw new CustomUserMessageAccountStatusException('Compte banni');
    }
}

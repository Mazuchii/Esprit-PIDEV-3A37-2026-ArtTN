<?php

namespace App\Tests\Service;

use App\Entity\User;
use App\Service\UserValidator;
use PHPUnit\Framework\TestCase;

class UserValidatorTest extends TestCase
{
    /**
     * Test 1 : Utilisateur valide
     */
    public function testValidUser()
    {
        $user = new User();
        $user->setNom('Victor Hugo');
        $user->setEmail('victor.hugo@gmail.com');
        $user->setPassword('password123');

        $validator = new UserValidator();
        $this->assertTrue($validator->validate($user));
    }

    /**
     * Test 2 : Utilisateur sans nom
     */
    public function testUserWithoutName()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Le nom est obligatoire.');

        $user = new User();
        $user->setEmail('test@gmail.com');
        $user->setPassword('password123');

        $validator = new UserValidator();
        $validator->validate($user);
    }

    /**
     * Test 3 : Utilisateur avec email invalide
     */
    public function testUserWithInvalidEmail()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('L\'email est invalide.');

        $user = new User();
        $user->setNom('Auteur Test');
        $user->setEmail('email_invalide');
        $user->setPassword('password123');

        $validator = new UserValidator();
        $validator->validate($user);
    }

    /**
     * Test 4 : Utilisateur avec mot de passe trop court (optionnel)
     */
    public function testUserWithShortPassword()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Le mot de passe doit contenir au moins 8 caractères.');

        $user = new User();
        $user->setNom('Auteur Test');
        $user->setEmail('test@gmail.com');
        $user->setPassword('short');

        $validator = new UserValidator();
        $validator->validate($user);
    }
}
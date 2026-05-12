<?php

namespace App\Tests\Security;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Security\JavaBcryptHasher;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

class BcryptJavaCompatibilityTest extends KernelTestCase
{
    public function testApplicationCreatesJavaCompatibleBcryptHash(): void
    {
        self::bootKernel();

        $javaBcryptHasher = static::getContainer()->get(JavaBcryptHasher::class);
        $hash = $javaBcryptHasher->hash('JavaInterop123!');

        self::assertMatchesRegularExpression('/^\$2a\$12\$/', $hash);
        self::assertTrue($javaBcryptHasher->verify('JavaInterop123!', $hash));
    }

    public function testSymfonyAcceptsJavaBcryptPrefixes(): void
    {
        self::bootKernel();

        $passwordHasherFactory = static::getContainer()->get(PasswordHasherFactoryInterface::class);
        $password = 'JavaInterop123!';
        $phpBcryptHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        foreach (['$2a$', '$2b$', '$2y$'] as $prefix) {
            $user = $this->createUser();
            $javaStyleHash = str_replace('$2y$', $prefix, $phpBcryptHash);
            self::assertTrue(
                $passwordHasherFactory->getPasswordHasher($user)->verify($javaStyleHash, $password),
                sprintf('Symfony must accept Java BCrypt hashes starting with %s.', $prefix)
            );
        }
    }

    public function testSymfonyLoginDoesNotUpgradeJavaBcryptHashToPhpPrefix(): void
    {
        self::bootKernel();

        $javaBcryptHasher = static::getContainer()->get(JavaBcryptHasher::class);
        $userRepository = static::getContainer()->get(UserRepository::class);
        $passwordHasherFactory = static::getContainer()->get(PasswordHasherFactoryInterface::class);
        $symfonyPasswordHasher = $passwordHasherFactory->getPasswordHasher($this->createUser());

        $hash = $javaBcryptHasher->hash('JavaInterop123!');

        self::assertMatchesRegularExpression('/^\$2a\$12\$/', $hash);
        self::assertTrue($symfonyPasswordHasher->verify($hash, 'JavaInterop123!'));
        self::assertNotInstanceOf(PasswordUpgraderInterface::class, $userRepository);
    }

    private function createUser(): User
    {
        return (new User())
            ->setEmail('interop@example.test')
            ->setNom('Interop')
            ->setPrenom('Java');
    }
}

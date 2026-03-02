<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\CompleteProfileFormType;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use KnpU\OAuth2ClientBundle\Client\Provider\GoogleClient;
use League\OAuth2\Client\Provider\GoogleUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class GoogleController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserRepository $userRepository,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly TokenStorageInterface $tokenStorage
    ) {}

    #[Route('/connect/google', name: 'connect_google_start')]
    public function connect(ClientRegistry $clientRegistry): Response
    {
        /** @var GoogleClient $client */
        $client = $clientRegistry->getClient('google');
        
        return $client->redirect([
            'email', 
            'profile', 
            'openid'
        ], []);
    }

    #[Route('/connect/google/check', name: 'connect_google_check')]
    public function connectCheck(Request $request, ClientRegistry $clientRegistry): Response
    {
        /** @var GoogleClient $client */
        $client = $clientRegistry->getClient('google');
        
        try {
            /** @var GoogleUser $googleUser */
            $googleUser = $client->fetchUser();
            
            $email = $googleUser->getEmail();
            if ($email === null) {
                throw new \Exception('Email non fourni par Google');
            }

            // Vérifier si l'utilisateur existe déjà
            $existingUser = $this->userRepository->findOneBy([
                'email' => $email
            ]);

            if ($existingUser instanceof User) {
                // Vérifier si le profil est complet
                if ($this->isProfileIncomplete($existingUser)) {
                    // Rediriger vers la page de complétion du profil
                    $request->getSession()->set('google_user_id', $existingUser->getId());
                    return $this->redirectToRoute('app_complete_profile');
                }
                // Connecter l'utilisateur existant
                $user = $existingUser;
            } else {
                // Créer un nouvel utilisateur
                $user = $this->createGoogleUser($googleUser, $email);
                if (!$user instanceof User) {
                    throw new \Exception('Erreur lors de la création de l\'utilisateur');
                }
                // Rediriger vers la page de complétion du profil
                $request->getSession()->set('google_user_id', $user->getId());
                return $this->redirectToRoute('app_complete_profile');
            }

            // Authentifier l'utilisateur manuellement avec persistance de la session
            $this->authenticateUser($user, $request);

            // Rediriger selon le rôle
            if (in_array('ROLE_ADMIN', $user->getRoles(), true)) {
                return $this->redirectToRoute('app_dashboard');
            }

            return $this->redirectToRoute('app_home');

        } catch (\Exception $e) {
            $this->addFlash('error', 'Erreur lors de la connexion avec Google : ' . $e->getMessage());
            return $this->redirectToRoute('app_login');
        }
    }

    #[Route('/complete-profile', name: 'app_complete_profile')]
    public function completeProfile(Request $request): Response
    {
        $userId = $request->getSession()->get('google_user_id');
        if (!is_int($userId) && !is_string($userId)) {
            return $this->redirectToRoute('app_login');
        }

        $user = $this->userRepository->find($userId);
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        $form = $this->createForm(CompleteProfileFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();

            // Supprimer l'ID de session
            $request->getSession()->remove('google_user_id');

            // Authentifier l'utilisateur avec persistance de la session
            $this->authenticateUser($user, $request);

            // Rediriger selon le rôle
            if (in_array('ROLE_ADMIN', $user->getRoles(), true)) {
                return $this->redirectToRoute('app_dashboard');
            }

            return $this->redirectToRoute('app_home');
        }

        return $this->render('security/complete_profile.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    /**
     * Authentifie l'utilisateur et persiste le token dans la session
     */
    private function authenticateUser(User $user, Request $request): void
    {
        // Créer le token d'authentification
        $token = new UsernamePasswordToken(
            $user,
            'main',
            $user->getRoles()
        );

        // Stocker le token dans le token storage
        $this->tokenStorage->setToken($token);

        // Persister le token dans la session avec la bonne clé
        $request->getSession()->set('_security_main', serialize($token));
    }

    private function createGoogleUser(GoogleUser $googleUser, string $email): User
    {
        $user = new User();

        // Informations de base avec gestion des valeurs null
        $user->setEmail($email);
        $user->setNom($googleUser->getLastName() ?? '');
        $user->setPrenom($googleUser->getFirstName() ?? '');
        $user->setTelephone(''); // Valeur par défaut string vide
        $user->setDateNaissance(null); // Valeur par défaut null (si DateTime|null est accepté)

        // Générer un mot de passe aléatoire sécurisé
        $randomPassword = bin2hex(random_bytes(16));
        $hashedPassword = $this->passwordHasher->hashPassword($user, $randomPassword);
        $user->setPassword($hashedPassword);

        // Ajouter le rôle utilisateur par défaut
        $user->setRoles(['ROLE_USER']);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    /**
     * Vérifie si le profil de l'utilisateur est incomplet
     */
    private function isProfileIncomplete(User $user): bool
    {
        return $user->getNom() === null 
            || $user->getNom() === ''
            || $user->getPrenom() === null 
            || $user->getPrenom() === ''
            || $user->getTelephone() === null 
            || $user->getTelephone() === ''
            || $user->getDateNaissance() === null;
    }
}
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
use Symfony\Component\Security\Http\Authentication\UserAuthenticatorInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class GoogleController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserRepository $userRepository,
        private UserPasswordHasherInterface $passwordHasher,
        private UserAuthenticatorInterface $userAuthenticator,
        private TokenStorageInterface $tokenStorage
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
            
            // Vérifier si l'utilisateur existe déjà
            $existingUser = $this->userRepository->findOneBy([
                'email' => $googleUser->getEmail()
            ]);

            if ($existingUser) {
                // Vérifier si le profil est complet
                if (!$existingUser->getNom() || !$existingUser->getPrenom() || !$existingUser->getTelephone() || !$existingUser->getDateNaissance()) {
                    // Rediriger vers la page de complétion du profil
                    $request->getSession()->set('google_user_id', $existingUser->getId());
                    return $this->redirectToRoute('app_complete_profile');
                }
                // Connecter l'utilisateur existant
                $user = $existingUser;
            } else {
                // Créer un nouvel utilisateur
                $user = $this->createGoogleUser($googleUser);
                // Rediriger vers la page de complétion du profil
                $request->getSession()->set('google_user_id', $user->getId());
                return $this->redirectToRoute('app_complete_profile');
            }

            // Authentifier l'utilisateur manuellement avec persistance de la session
            $this->authenticateUser($user, $request);

            // Rediriger selon le rôle
            if (in_array('ROLE_ADMIN', $user->getRoles())) {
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
        if (!$userId) {
            return $this->redirectToRoute('app_login');
        }

        $user = $this->userRepository->find($userId);
        if (!$user) {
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
            if (in_array('ROLE_ADMIN', $user->getRoles())) {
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

    private function createGoogleUser(GoogleUser $googleUser): User
    {
        $user = new User();

        // Informations de base
        $user->setEmail($googleUser->getEmail());
        $user->setNom($googleUser->getLastName() ?? null);
        $user->setPrenom($googleUser->getFirstName() ?? null);
        $user->setTelephone(null); // Valeur par défaut
        $user->setDateNaissance(null); // Valeur par défaut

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
}

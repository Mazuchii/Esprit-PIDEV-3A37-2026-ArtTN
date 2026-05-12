<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\CompleteProfileFormType;
use App\Repository\UserRepository;
use App\Security\ActiveUserChecker;
use App\Security\JavaBcryptHasher;
use Doctrine\ORM\EntityManagerInterface;
use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use KnpU\OAuth2ClientBundle\Client\Provider\GoogleClient;
use League\OAuth2\Client\Provider\GoogleUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Http\Authentication\UserAuthenticatorInterface;

class GoogleController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserRepository $userRepository,
        private JavaBcryptHasher $javaBcryptHasher,
        private UserAuthenticatorInterface $userAuthenticator,
        private TokenStorageInterface $tokenStorage,
        private ActiveUserChecker $activeUserChecker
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
            
            // Vأ©rifier si l'utilisateur existe dأ©jأ 
            $existingUser = $this->userRepository->findOneBy([
                'email' => $googleUser->getEmail()
            ]);

            if ($existingUser) {
                $this->activeUserChecker->checkUser($existingUser);

                // Vأ©rifier si le profil est complet
                if (!$existingUser->getNom() || !$existingUser->getPrenom()) {
                    // Rediriger vers la page de complأ©tion du profil
                    $request->getSession()->set('google_user_id', $existingUser->getId());
                    return $this->redirectToRoute('app_complete_profile');
                }
                // Connecter l'utilisateur existant
                $user = $existingUser;
            } else {
                // Crأ©er un nouvel utilisateur
                $user = $this->createGoogleUser($googleUser);
                // Rediriger vers la page de complأ©tion du profil
                $request->getSession()->set('google_user_id', $user->getId());
                return $this->redirectToRoute('app_complete_profile');
            }

            $this->activeUserChecker->checkUser($user);

            // Authentifier l'utilisateur manuellement avec persistance de la session
            $this->authenticateUser($user, $request);

            // Rediriger selon le rأ´le
            if (in_array('ROLE_ADMIN', $user->getRoles())) {
                return $this->redirectToRoute('app_dashboard');
            }

            return $this->redirectToRoute('app_home');

        } catch (\Exception $e) {
            if ($request->getSession()->has('banned_user')) {
                return $this->redirectToRoute('app_login', ['banned' => 1]);
            }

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
            /** @var UploadedFile|null $profilePictureFile */
            $profilePictureFile = $form->get('profilePictureFile')->getData();
            if ($profilePictureFile instanceof UploadedFile) {
                $user->setProfilePicture($this->uploadProfilePicture($profilePictureFile));
            }

            $this->entityManager->flush();

            // Supprimer l'ID de session
            $request->getSession()->remove('google_user_id');

            $this->activeUserChecker->checkUser($user);

            // Authentifier l'utilisateur avec persistance de la session
            $this->authenticateUser($user, $request);

            // Rediriger selon le rأ´le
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
        // Crأ©er le token d'authentification
        $token = new UsernamePasswordToken(
            $user,
            'main',
            $user->getRoles()
        );

        // Stocker le token dans le token storage
        $this->tokenStorage->setToken($token);

        // Persister le token dans la session avec la bonne clأ©
        $request->getSession()->set('_security_main', serialize($token));
    }

    private function createGoogleUser(GoogleUser $googleUser): User
    {
        $user = new User();

        // Informations de base
        $user->setEmail($googleUser->getEmail());
        $user->setNom($googleUser->getLastName() ?? null);
        $user->setPrenom($googleUser->getFirstName() ?? null);

        // Gأ©nأ©rer un mot de passe alأ©atoire sأ©curisأ©
        $randomPassword = bin2hex(random_bytes(16));
        $hashedPassword = $this->javaBcryptHasher->hash($randomPassword);
        $user->setPassword($hashedPassword);

        // Ajouter le rأ´le utilisateur par dأ©faut
        $user->setRoles(['ROLE_USER']);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    private function uploadProfilePicture(UploadedFile $file): string
    {
        $uploadDirectory = $this->getParameter('kernel.project_dir') . '/public/uploads/profile_pictures';
        if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0775, true) && !is_dir($uploadDirectory)) {
            throw new \RuntimeException(sprintf('Impossible de creer le dossier: %s', $uploadDirectory));
        }

        $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeName = trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $originalName), '-');
        $safeName = $safeName !== '' ? strtolower($safeName) : 'profile';
        $extension = $file->guessExtension() ?: 'bin';
        $fileName = sprintf('%s-%s.%s', $safeName, uniqid('', true), $extension);

        $file->move($uploadDirectory, $fileName);

        return 'uploads/profile_pictures/' . $fileName;
    }
}

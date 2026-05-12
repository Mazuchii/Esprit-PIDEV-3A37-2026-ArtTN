<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationFormType;
use App\Security\JavaBcryptHasher;
use App\Service\FraudDetectionService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register')]
    public function register(
        Request $request, 
        JavaBcryptHasher $javaBcryptHasher,
        EntityManagerInterface $entityManager,
        FraudDetectionService $fraudService
    ): Response
    {
        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plainPassword = $form->get('plainPassword')->getData();

            /** @var UploadedFile|null $profilePictureFile */
            $profilePictureFile = $form->get('profilePictureFile')->getData();
            if ($profilePictureFile instanceof UploadedFile) {
                $user->setProfilePicture($this->uploadProfilePicture($profilePictureFile));
            }

            // 1. Hasher le mot de passe au format jBCrypt Java: $2a$ avec cost 12
            $user->setPassword($javaBcryptHasher->hash($plainPassword));

            // 2. �o. ANALYSE IA FRAUDE
            try {
                $fraudResult = $fraudService->predict($user, $plainPassword);
                
                // Stocker les résultats
                $user->setFraudScore($fraudResult['score']);
                $user->setFraudLevel($fraudResult['level']);
                $user->setIsFraud($fraudResult['is_fraud']);
                $user->setFraudCheckedAt(new \DateTime());
                
                // 3. �o. COMPTE SUSPECT ? �?' Désactiver
                if ($fraudResult['is_fraud']) {
                $user->setIsActive(false);
                $user->setRole('USER');
                $this->addFlash('warning', 'Votre compte est en cours de vérification.');
            } else {
                $user->setIsActive(true);
                $user->setRole('USER');
                $this->addFlash('success', 'Inscription réussie !');
            }
                
            } catch (\Exception $e) {
                // Sécurité : en cas d'erreur, on laisse passer
                $user->setIsActive(true);
                $user->setRole('USER');
                $user->setIsFraud(false);
                $user->setFraudScore(0);
            }

            $entityManager->persist($user);
            $entityManager->flush();

            return $this->redirectToRoute('app_login');
        }

        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form,
        ]);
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

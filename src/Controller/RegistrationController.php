<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationFormType;
use App\Service\FraudDetectionService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register')]
    public function register(
        Request $request, 
        UserPasswordHasherInterface $userPasswordHasher, 
        EntityManagerInterface $entityManager,
        FraudDetectionService $fraudService
    ): Response
    {
        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // 1. Hasher le mot de passe
            $user->setPassword(
                $userPasswordHasher->hashPassword(
                    $user,
                    $form->get('plainPassword')->getData()
                )
            );

            // 2. �o. ANALYSE IA FRAUDE
            try {
                $fraudResult = $fraudService->predict($user);
                
                // Stocker les résultats
                $user->setFraudScore($fraudResult['score']);
                $user->setFraudLevel($fraudResult['level']);
                $user->setIsFraud($fraudResult['is_fraud']);
                $user->setFraudCheckedAt(new \DateTime());
                
                // 3. �o. COMPTE SUSPECT ? �?' Désactiver
                if ($fraudResult['is_fraud']) {
                $user->setIsActive(false);
                $user->setRoles(['ROLE_PENDING']);
                $this->addFlash('warning', 'Votre compte est en cours de vérification.');
            } else {
                $user->setIsActive(true);
                $user->setRoles(['ROLE_USER']);
                $this->addFlash('success', 'Inscription réussie !');
            }
                
            } catch (\Exception $e) {
                // Sécurité : en cas d'erreur, on laisse passer
                $user->setIsActive(true);
                $user->setRoles(['ROLE_USER']);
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
}
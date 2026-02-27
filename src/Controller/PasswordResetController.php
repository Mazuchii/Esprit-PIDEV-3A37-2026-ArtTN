<?php

namespace App\Controller;

use App\Entity\PasswordReset;
use App\Form\ResetPasswordRequestFormType;
use App\Form\ResetPasswordFormType;
use App\Repository\UserRepository;
use App\Repository\PasswordResetRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class PasswordResetController extends AbstractController
{
    #[Route('/mot-de-passe-oublie', name: 'app_forgot_password_request')]
    public function request(
        Request $request,
        UserRepository $userRepository,
        PasswordResetRepository $passwordResetRepository,
        EntityManagerInterface $entityManager,
        MailerInterface $mailer
    ): Response {
        $form = $this->createForm(ResetPasswordRequestFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $email = $form->get('email')->getData();
            $user = $userRepository->findOneBy(['email' => $email]);

            if ($user) {
                // Invalider tous les anciens codes
                $passwordResetRepository->invalidateAllForUser($user);

                // Créer un nouveau code
                $passwordReset = new PasswordReset();
                $passwordReset->setUser($user);
                
                $entityManager->persist($passwordReset);
                $entityManager->flush();

                // Envoyer l'email
                $this->sendResetCode($user, $passwordReset->getCode(), $mailer);
            }

            // Toujours le même message (sécurité)
            $this->addFlash('success', 'Si un compte existe avec cet email, vous recevrez un code sous 2 minutes.');
            return $this->redirectToRoute('app_forgot_password_request');
        }

        return $this->render('security/forgot_password.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/reinitialiser-mot-de-passe', name: 'app_reset_password')]
    public function reset(
        Request $request,
        UserRepository $userRepository,
        PasswordResetRepository $passwordResetRepository,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        $form = $this->createForm(ResetPasswordFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $email = $data['email'];
            $code = $data['code'];
            $newPassword = $data['plainPassword'];

            $user = $userRepository->findOneBy(['email' => $email]);

            if (!$user) {
                $this->addFlash('error', 'Email ou code invalide.');
                return $this->redirectToRoute('app_reset_password');
            }

            $validReset = $passwordResetRepository->findValidCode($user, $code);

            if (!$validReset) {
                $this->addFlash('error', 'Code invalide ou expiré.');
                return $this->redirectToRoute('app_reset_password');
            }

            // Mettre à jour le mot de passe
            $user->setPassword(
                $passwordHasher->hashPassword($user, $newPassword)
            );

            // Marquer le code comme utilisé
            $validReset->setIsUsed(true);
            
            $entityManager->flush();

            return $this->redirectToRoute('app_login');
        }

        return $this->render('security/reset_password.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    private function sendResetCode($user, string $code, MailerInterface $mailer): void
    {
        $email = (new Email())
            ->from('yesmine.chourou@esprit.tn')
            ->to($user->getEmail())
            ->subject('�Y"� Code de réinitialisation - Art.tn')
            ->html($this->renderView('emails/reset_code.html.twig', [
                'user' => $user,
                'code' => $code
            ]));

        $mailer->send($email);
    }
}
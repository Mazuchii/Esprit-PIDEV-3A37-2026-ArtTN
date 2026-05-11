<?php

namespace App\Controller;

use App\Form\ResetPasswordFormType;
use App\Form\ResetPasswordRequestFormType;
use App\Repository\UserRepository;
use App\Security\JavaBcryptHasher;
use App\Service\EmailService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Attribute\Route;

class PasswordResetController extends AbstractController
{
    #[Route('/mot-de-passe-oublie', name: 'app_forgot_password_request')]
    public function request(
        Request $request,
        UserRepository $userRepository,
        EmailService $emailService,
        SessionInterface $session
    ): Response {
        $form = $this->createForm(ResetPasswordRequestFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $email = $form->get('email')->getData();
            $user = $userRepository->findOneBy(['email' => $email]);

            if ($user) {
                $code = (string) random_int(100000, 999999);
                $session->set('password_reset_' . $email, [
                    'code' => $code,
                    'expires_at' => time() + 900,
                ]);
                $emailService->sendPasswordResetEmail($user, $code);
            }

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
        EntityManagerInterface $entityManager,
        JavaBcryptHasher $javaBcryptHasher,
        SessionInterface $session
    ): Response {
        $form = $this->createForm(ResetPasswordFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $email = $data['email'];
            $resetData = $session->get('password_reset_' . $email);

            if (!$resetData || $resetData['expires_at'] < time() || $resetData['code'] !== $data['code']) {
                $this->addFlash('error', 'Code invalide ou expire.');
                return $this->redirectToRoute('app_reset_password');
            }

            $user = $userRepository->findOneBy(['email' => $email]);
            if (!$user) {
                $this->addFlash('error', 'Email ou code invalide.');
                return $this->redirectToRoute('app_reset_password');
            }

            $user->setPassword($javaBcryptHasher->hash($data['plainPassword']));
            $entityManager->flush();
            $session->remove('password_reset_' . $email);

            return $this->redirectToRoute('app_login');
        }

        return $this->render('security/reset_password.html.twig', [
            'form' => $form->createView(),
        ]);
    }

}

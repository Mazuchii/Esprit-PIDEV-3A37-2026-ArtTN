<?php

namespace App\Controller;

use App\Entity\Don;
use App\Form\DonType;
use App\Repository\DonRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Form\FormError;

#[Route('/don')]
final class DonController extends AbstractController
{
    #[Route(name: 'app_don_index', methods: ['GET'])]
    public function index(DonRepository $donRepository): Response
    {
        return $this->render('don/index.html.twig', [
            'dons' => $donRepository->findAll(),
        ]);
    }

    #[Route('/my-donations', name: 'app_don_my_donations', methods: ['GET'])]
    public function myDonations(DonRepository $donRepository): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        // Get all donations and filter by sponsor's associated user or by user
        $allDons = $donRepository->findAll();
        $userDons = array_filter($allDons, function($don) use ($user) {
            // For now, return all dons - adjust logic based on your business need
            return true;
        });

        return $this->render('don/my_donations.html.twig', [
            'dons' => $userDons,
        ]);
    }

    #[Route('/new', name: 'app_don_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, ValidatorInterface $validator): Response
    {
        $don = new Don();
        $form = $this->createForm(DonType::class, $don);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            // Manually validate the entity using ValidatorInterface for server-side validation
            $violations = $validator->validate($don);

            if (count($violations) === 0) {
                $entityManager->persist($don);
                $entityManager->flush();

                return $this->redirectToRoute('app_don_index', [], Response::HTTP_SEE_OTHER);
            } else {
                // Add violations to the form for display
                foreach ($violations as $violation) {
                    $form->get($violation->getPropertyPath())->addError(new FormError($violation->getMessage()));
                }
            }
        }

        return $this->render('don/new.html.twig', [
            'don' => $don,
            'form' => $form,
        ]);
    }

    #[Route('/validate-field', name: 'app_don_validate_field', methods: ['POST'])]
    public function validateField(Request $request, ValidatorInterface $validator): JsonResponse
    {
        $field = $request->request->get('field');
        $value = $request->request->get('value');

        if (!$field) {
            return new JsonResponse(['errors' => ['Champ invalide']], Response::HTTP_BAD_REQUEST);
        }

        $violations = $validator->validatePropertyValue(\App\Entity\Don::class, $field, $value);

        $errors = [];
        foreach ($violations as $violation) {
            $errors[] = $violation->getMessage();
        }

        return new JsonResponse(['errors' => $errors]);
    }

    #[Route('/{id}', name: 'app_don_show', methods: ['GET'])]
    public function show(Don $don): Response
    {
        return $this->render('don/show.html.twig', [
            'don' => $don,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_don_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Don $don, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(DonType::class, $don);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_don_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('don/edit.html.twig', [
            'don' => $don,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_don_delete', methods: ['POST'])]
    public function delete(Request $request, Don $don, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$don->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($don);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_don_index', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}/accept', name: 'app_don_accept', methods: ['POST'])]
    public function accept(Request $request, Don $don, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('accept'.$don->getId(), $request->getPayload()->getString('_token'))) {
            $don->setStatus('accepted');
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_dashboard', ['section' => 'sponsor'], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}/decline', name: 'app_don_decline', methods: ['POST'])]
    public function decline(Request $request, Don $don, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('decline'.$don->getId(), $request->getPayload()->getString('_token'))) {
            $don->setStatus('declined');
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_dashboard', ['section' => 'sponsor'], Response::HTTP_SEE_OTHER);
    }
}

<?php

namespace App\Controller;

use App\Entity\Don;
use App\Entity\Pack;
use App\Form\DonType;
use App\Repository\DonRepository;
use App\Repository\EvenementRepository;
use App\Repository\PackRepository;
use App\Repository\SponsorRepository;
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
        $userDons = array_filter($allDons, function($don) {
            // For now, return all dons - adjust logic based on your business need
            return true;
        });

        return $this->render('don/my_donations.html.twig', [
            'dons' => $userDons,
        ]);
    }

    #[Route('/new', name: 'app_don_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        ValidatorInterface $validator,
        EvenementRepository $evenementRepository,
        PackRepository $packRepository,
        SponsorRepository $sponsorRepository
    ): Response
    {
        $don = new Don();

        $evenementId = $request->query->getInt('evenement');
        $packId = $request->query->getInt('pack');
        $sponsorId = $request->query->getInt('sponsor');
        $donLibre = filter_var($request->query->get('libre', false), FILTER_VALIDATE_BOOL);

        if ($evenementId > 0) {
            $evenement = $evenementRepository->find($evenementId);
            if ($evenement !== null) {
                $don->setEvenement($evenement);
            }
        }

        if ($packId > 0 && !$donLibre) {
            $pack = $packRepository->find($packId);
            if ($pack !== null) {
                $donEvenement = $don->getEvenement();
                $packEvenement = $pack->getEvenement();
                if ($donEvenement === null || ($packEvenement !== null && $packEvenement->getId() === $donEvenement->getId())) {
                    $don->setPack($pack);
                    $don->setMontant((float) $pack->getMontant());
                    $don->setEvenement($pack->getEvenement());
                }
            }
        }

        if ($sponsorId > 0) {
            $sponsor = $sponsorRepository->find($sponsorId);
            if ($sponsor !== null) {
                $don->setSponsor($sponsor);
            }
        }

        $form = $this->createForm(DonType::class, $don, [
            'allow_pack_selection' => !$donLibre && $packId === 0,
            'evenement' => $don->getEvenement(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if ($don->getPack() instanceof Pack) {
                // Un pack impose son montant.
                $don->setMontant((float) $don->getPack()->getMontant());
                $don->setEvenement($don->getPack()->getEvenement());
            }

            // Manually validate the entity using ValidatorInterface for server-side validation
            $violations = $validator->validate($don);

            if (count($violations) === 0) {
                $entityManager->persist($don);
                $entityManager->flush();

                return $this->redirectToRoute('app_don_index', [], Response::HTTP_SEE_OTHER);
            } else {
                // Add violations to the form for display
                foreach ($violations as $violation) {
                    $field = $violation->getPropertyPath();
                    if ($form->has($field)) {
                        $form->get($field)->addError(new FormError($violation->getMessage()));
                    } else {
                        $form->addError(new FormError($violation->getMessage()));
                    }
                }
            }
        }

        return $this->render('don/new.html.twig', [
            'don' => $don,
            'form' => $form,
            'don_libre' => $donLibre,
            'pack_selectionne' => $don->getPack(),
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

        $violations = $validator->validatePropertyValue(\App\Entity\Don::class, (string)$field, (string)$value);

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
        $form = $this->createForm(DonType::class, $don, [
            'evenement' => $don->getEvenement(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_don_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('don/edit.html.twig', [
            'don' => $don,
            'form' => $form,
            'don_libre' => false,
            'pack_selectionne' => $don->getPack(),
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

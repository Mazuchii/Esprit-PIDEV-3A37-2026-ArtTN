<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/don')]
final class DonController extends AbstractController
{
    #[Route(name: 'app_don_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('don/index.html.twig', [
            'dons' => [],
        ]);
    }

    #[Route('/my-donations', name: 'app_don_my_donations', methods: ['GET'])]
    public function myDonations(): Response
    {
        return $this->render('don/my_donations.html.twig', [
            'dons' => [],
        ]);
    }

    #[Route('/new', name: 'app_don_new', methods: ['GET', 'POST'])]
    public function new(): Response
    {
        $this->addFlash('info', 'Les dons ne sont pas stockes dans le schema esprit_museum.');
        return $this->redirectToRoute('app_sponsor_index');
    }

    #[Route('/validate-field', name: 'app_don_validate_field', methods: ['POST'])]
    public function validateField(Request $request): JsonResponse
    {
        return new JsonResponse(['errors' => []]);
    }
}

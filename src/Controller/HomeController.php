<?php

namespace App\Controller;

use App\Repository\EvenementRepository;
use App\Repository\ProduitRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(): Response
    {
        $user = $this->getUser();

        if ($user) {
            if ($user->getEmail() === 'yesminechourou@gmail.com') {
                return $this->redirectToRoute('app_dashboard');
            }
            return $this->redirectToRoute('app_user_home');
        }

        return $this->redirectToRoute('app_login');
    }

    #[Route('/user-home', name: 'app_user_home')]
    public function userHome(EvenementRepository $evenementRepository, ProduitRepository $produitRepository): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        return $this->render('user_home/index.html.twig', [
            'evenements' => $evenementRepository->findBy([], ['dateEvenement' => 'ASC'], 3),
            'produits' => $produitRepository->findBy(['isAvailable' => true], ['id' => 'DESC'], 3),
            'totalEvenements' => $evenementRepository->count([]),
            'totalProduits' => $produitRepository->count(['isAvailable' => true]),
        ]);
    }
}

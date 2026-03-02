<?php

namespace App\Controller;

use App\Entity\Evenement;
use App\Repository\PackRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/packs')]
final class PackController extends AbstractController
{
    #[Route('/evenement/{id}', name: 'app_pack_pricing', methods: ['GET'])]
    public function pricing(Evenement $evenement, PackRepository $packRepository): Response
    {
        $packs = $packRepository->findByEvenementOrdered($evenement);

        return $this->render('pack/pricing.html.twig', [
            'evenement' => $evenement,
            'packs' => $packs,
        ]);
    }
}

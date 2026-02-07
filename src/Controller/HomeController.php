<?php
// src/Controller/HomeController.php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(): Response
    {
        return $this->render('homepage.html.twig');
    }
    
    #[Route('/evenements', name: 'app_evenements')]
    public function evenements(): Response
    {
        return $this->render('evenements.html.twig', [
            'message' => 'Page des événements',
        ]);
    }
}
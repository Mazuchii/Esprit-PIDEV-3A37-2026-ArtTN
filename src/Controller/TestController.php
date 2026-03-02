<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class TestController extends AbstractController
{
    #[Route('/test/render', name: 'test_render')]
    public function testRender(): Response
    {
        return new Response('Test response - Symfony is working!');
    }
    
    #[Route('/test/twig', name: 'test_twig')]
    public function testTwig(): Response
    {
        return $this->render('test/twig.html.twig', [
            'message' => 'Hello from Twig!'
        ]);
    }
}

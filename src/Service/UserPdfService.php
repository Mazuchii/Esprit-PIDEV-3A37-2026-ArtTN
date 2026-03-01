<?php

namespace App\Service;

use App\Repository\UserRepository;
use Dompdf\Dompdf;
use Dompdf\Options;
use Twig\Environment;

class UserPdfService
{
    public function __construct(
        private UserRepository $userRepository,
        private Environment $twig
    ) {}

    public function generateUserListPdf(): string
    {
        // Récupérer tous les utilisateurs
        $users = $this->userRepository->findAll();
        
        // Séparer admins et utilisateurs normaux
        $admins = [];
        $regularUsers = [];
        
        foreach ($users as $user) {
            if (in_array('ROLE_ADMIN', $user->getRoles())) {
                $admins[] = $user;
            } else {
                $regularUsers[] = $user;
            }
        }

        // Générer le HTML
        $html = $this->twig->render('pdf/users_list.html.twig', [
            'admins' => $admins,
            'regularUsers' => $regularUsers,
            'generated_at' => new \DateTime()
        ]);

        // Configurer Dompdf
        $options = new Options();
        $options->set('defaultFont', 'Arial');
        $options->set('isHtml5ParserEnabled', true);
        
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return $dompdf->output();
    }
}
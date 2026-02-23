<?php

namespace App\Controller;

use App\Entity\DemandeJob;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class RendezVousController extends AbstractController
{
    #[Route('/admin/rendez-vous/{id}', name: 'admin_rendez_vous', methods: ['GET', 'POST'])]
    public function rendezVous(Request $request, DemandeJob $demandeJob, EntityManagerInterface $entityManager): Response
    {
        $rdvDate = $demandeJob->getRdvDate();
        if ($request->isMethod('POST')) {
            $rdvDateInput = $request->request->get('rdv_date');
            if ($rdvDateInput) {
                $rdvDateObj = \DateTime::createFromFormat('Y-m-d\TH:i', $rdvDateInput);
                if ($rdvDateObj) {
                    $demandeJob->setRdvDate($rdvDateObj);
                    $entityManager->flush();
                    $rdvDate = $rdvDateObj;
                }
            }
        }
        $jitsiLink = 'https://meet.jit.si/' . $demandeJob->getId();
        return $this->render('admin/rendez_vous.html.twig', [
            'demandeJob' => $demandeJob,
            'jitsiLink' => $jitsiLink,
            'rdvDate' => $rdvDate,
        ]);
    }
}

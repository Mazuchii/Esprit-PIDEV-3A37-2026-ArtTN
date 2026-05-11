<?php

namespace App\Controller;

use App\Repository\EvenementRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

class ChatbotController extends AbstractController
{
    #[Route('/chatbot/ask', name: 'app_chatbot_ask', methods: ['POST'])]
    public function ask(Request $request, EvenementRepository $repo): JsonResponse
    {
        // 1. Récupération du message
        $data = json_decode($request->getContent(), true);
        $userMessage = mb_strtolower(trim($data['message'] ?? ''));

        if (empty($userMessage)) {
            return new JsonResponse(['reply' => "Bonjour �Y~S Je suis l'assistant Art.TN. Que cherchez-vous ?"]);
        }

        // 2. Recherche locale dans les événements (Nom, Catégorie, Date)
        $evenements = $repo->findAll();
        $matches = [];

        foreach ($evenements as $event) {
            $titre = mb_strtolower($event->getTitre() ?? '');
            $cat = mb_strtolower($event->getCategorie() ?? '');
            // On vérifie si getDateEvenement() existe, sinon utilise getDateEv() selon ton entité
            $dateObj = method_exists($event, 'getDateEvenement') ? $event->getDateEvenement() : $event->getDateEv();
            $dateFr = $dateObj ? $dateObj->format('d/m/Y') : '';

            // LOGIQUE : Si le message contient le titre, la catégorie ou la date
            if (
                ($titre !== '' && str_contains($userMessage, $titre)) || 
                ($cat !== '' && str_contains($userMessage, $cat)) || 
                ($dateFr !== '' && str_contains($userMessage, $dateFr))
            ) {
                $matches[] = "�o� **" . $event->getTitre() . "** (" . $event->getCategorie() . ") le " . $dateFr . " à " . $event->getLieu();
            }
        }

        // 3. Construction de la réponse
        if (count($matches) > 0) {
            $reply = "J'ai trouvé ces événements pour vous :\n\n" . implode("\n", $matches);
        } else {
            $reply = "Désolé, je n'ai rien trouvé pour '" . $data['message'] . "'. Essayez de taper une catégorie (Danse, Théâtre) ou une date (13/02/2026).";
        }

        return new JsonResponse(['reply' => $reply]);
    }
}
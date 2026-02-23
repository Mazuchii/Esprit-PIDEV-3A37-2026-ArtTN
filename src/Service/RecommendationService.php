<?php

namespace App\Service;

use App\Entity\Evenement;
use App\Entity\Reservation;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Service de recommandation basé sur le filtrage collaboratif
 * Calcule un score de similarité entre événements
 */
class RecommendationService
{
    private EntityManagerInterface $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    /**
     * Récupère les événements recommandés basés sur:
     * - Même catégorie (poids fort)
     * - Événements réservés par les mêmes utilisateurs (filtrage collaboratif)
     * - Gamme de prix similaire (+/- 20%)
     *
     * @param Evenement $currentEvent L'événement actuel
     * @param int $limit Nombre de recommandations à retourner
     * @return array Liste des événements recommandés avec leur score de similarité
     */
    public function getRecommendations(Evenement $currentEvent, int $limit = 3): array
    {
        $currentPrix = $currentEvent->getPrix();
        $currentCategorie = $currentEvent->getCategorie();
        $currentEventId = $currentEvent->getId();

        // 1. Récupérer les utilisateurs qui ont réservé l'événement actuel
        $userIds = $this->getUsersWhoReservedEvent($currentEventId);

        // 2. Récupérer les événements réservés par ces utilisateurs (sauf l'événement actuel)
        $competingEventIds = $this->getEventsReservedByUsers($userIds, $currentEventId);

        // 3. Construire la requête principale avec scoring
        $queryBuilder = $this->entityManager->createQueryBuilder()
            ->select('e')
            ->from(Evenement::class, 'e')
            ->where('e.id != :currentId')
            ->setParameter('currentId', $currentEventId);

        // Ajouter les événements de la même catégorie (priorité haute)
        $queryBuilder->andWhere('e.categorie = :categorie')
            ->setParameter('categorie', $currentCategorie);

        // Prix similaire (+/- 20%)
        $minPrice = $currentPrix * 0.8;
        $maxPrice = $currentPrix * 1.2;
        $queryBuilder->andWhere('e.prix BETWEEN :minPrice AND :maxPrice')
            ->setParameter('minPrice', $minPrice)
            ->setParameter('maxPrice', $maxPrice);

        // Trier par date (événements à venir en premier)
        $queryBuilder->orderBy('e.date_evenement', 'ASC');

        // Limiter les résultats
        $queryBuilder->setMaxResults($limit * 3);

        $sameCategoryEvents = $queryBuilder->getQuery()->getResult();

        // 4. Si pas assez d'événements de même catégorie, chercher dans d'autres catégories
        if (count($sameCategoryEvents) < $limit) {
            $otherEvents = $this->getOtherCategoryEvents(
                $currentEventId, 
                $currentCategorie, 
                $minPrice, 
                $maxPrice, 
                $limit
            );
            
            $sameCategoryEvents = array_merge($sameCategoryEvents, $otherEvents);
        }

        // 5. Calculer le score de similarité pour chaque événement
        $scoredEvents = [];
        foreach ($sameCategoryEvents as $event) {
            $score = $this->calculateSimilarityScore(
                $event,
                $currentEvent,
                $competingEventIds
            );
            
            $scoredEvents[] = [
                'event' => $event,
                'score' => $score
            ];
        }

        // 6. Trier par score décroissant et limiter
        usort($scoredEvents, function($a, $b) {
            return $b['score'] - $a['score'];
        });

        return array_slice($scoredEvents, 0, $limit);
    }

    /**
     * Récupère les IDs des utilisateurs qui ont réservé un événement
     */
    private function getUsersWhoReservedEvent(int $eventId): array
    {
        $result = $this->entityManager->createQueryBuilder()
            ->select('IDENTITY(r.user) as userId')
            ->from(Reservation::class, 'r')
            ->where('r.evenement = :eventId')
            ->andWhere('r.statut = :statut')
            ->setParameter('eventId', $eventId)
            ->setParameter('statut', 'acceptée')
            ->groupBy('r.user')
            ->getQuery()
            ->getResult();

        $userIds = [];
        foreach ($result as $row) {
            if ($row['userId'] !== null) {
                $userIds[] = (int) $row['userId'];
            }
        }

        return $userIds;
    }

    /**
     * Récupère les événements réservés par une liste d'utilisateurs
     */
    private function getEventsReservedByUsers(array $userIds, int $excludeEventId): array
    {
        if (empty($userIds)) {
            return [];
        }

        $result = $this->entityManager->createQueryBuilder()
            ->select('IDENTITY(r.evenement) as eventId')
            ->from(Reservation::class, 'r')
            ->where('r.user IN (:userIds)')
            ->andWhere('r.evenement != :excludeEventId')
            ->andWhere('r.statut = :statut')
            ->setParameter('userIds', $userIds)
            ->setParameter('excludeEventId', $excludeEventId)
            ->setParameter('statut', 'acceptée')
            ->groupBy('r.evenement')
            ->getQuery()
            ->getResult();

        $eventIds = [];
        foreach ($result as $row) {
            if ($row['eventId'] !== null) {
                $eventIds[] = (int) $row['eventId'];
            }
        }

        return $eventIds;
    }

    /**
     * Récupère des événements d'autres catégories si pas assez de résultats
     */
    private function getOtherCategoryEvents(
        int $currentEventId,
        string $currentCategory,
        float $minPrice,
        float $maxPrice,
        int $limit
    ): array {
        return $this->entityManager->createQueryBuilder()
            ->select('e')
            ->from(Evenement::class, 'e')
            ->where('e.id != :currentId')
            ->andWhere('e.categorie != :categorie')
            ->andWhere('e.prix BETWEEN :minPrice AND :maxPrice')
            ->andWhere('e.date_evenement > :now')
            ->setParameter('currentId', $currentEventId)
            ->setParameter('categorie', $currentCategory)
            ->setParameter('minPrice', $minPrice)
            ->setParameter('maxPrice', $maxPrice)
            ->setParameter('now', new \DateTime())
            ->orderBy('e.date_evenement', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Calcule le score de similarité entre deux événements
     * 
     * Score basé sur:
     * - Même catégorie: +10 points
     * - Réservé par les mêmes utilisateurs: +5 points par utilisateur commun
     * - Prix similaire: +3 points
     * - Événement à venir: +2 points
     */
    private function calculateSimilarityScore(
        Evenement $event,
        Evenement $currentEvent,
        array $competingEventIds
    ): float {
        $score = 0.0;

        // Même catégorie (poids fort)
        if ($event->getCategorie() === $currentEvent->getCategorie()) {
            $score += 10.0;
        }

        // Filtrage collaboratif: événement réservé par les mêmes utilisateurs
        if (in_array($event->getId(), $competingEventIds)) {
            $score += 5.0;
        }

        // Prix similaire (+/- 20%)
        $currentPrix = $currentEvent->getPrix();
        $eventPrix = $event->getPrix();
        $priceDiff = abs($currentPrix - $eventPrix) / $currentPrix;
        
        if ($priceDiff <= 0.2) {
            $score += 3.0 * (1 - $priceDiff);
        }

        // Événement à venir (plus pertinent)
        if ($event->getDateEvenement() > new \DateTime()) {
            $score += 2.0;
        }

        return $score;
    }
}

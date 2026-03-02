<?php

namespace App\Service;

use App\Entity\Evenement;
use App\Entity\Reservation;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Service de recommandation basé sur le filtrage collaboratif
 * Calcule des recommandations basées sur:
 * - Même catégorie (poids fort)
 * - Utilisateurs ayant réservé les mêmes événements
 * - Gamme de prix similaire (+/- 20%)
 */
class RecommendationService
{
    private EntityManagerInterface $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    /**
     * Obtient des recommandations pour un événement donné
     * 
     * @param Evenement $currentEvent L'événement actuel
     * @param int $limit Nombre de recommandations à retourner
     * @return array Tableau d'événements recommandés avec score de similarité
     */
    public function getRecommendations(Evenement $currentEvent, int $limit = 3): array
    {
        // Récupérer les IDs des événements réservés par les mêmes utilisateurs
        $similarUserEventIds = $this->getEventsFromSimilarUsers($currentEvent);
        
        // Récupérer les événements de la même catégorie
        $sameCategoryEventIds = $this->getEventsFromSameCategory($currentEvent);
        
        // Calculer les scores de similarité pour chaque événement
        $scoredEvents = $this->calculateSimilarityScores(
            $currentEvent,
            $sameCategoryEventIds,
            $similarUserEventIds
        );
        
        // Trier par score décroissant et limiter
        usort($scoredEvents, function (array $a, array $b): int {
            return $b['score'] <=> $a['score'];
        });
        
        return array_slice($scoredEvents, 0, $limit);
    }

    /**
     * Récupère les événements réservés par les utilisateurs qui ont réservé l'événement actuel
     * (Filtrage collaboratif - intersection des audiences)
     */
    private function getEventsFromSimilarUsers(Evenement $currentEvent): array
    {
        // Récupérer les IDs des utilisateurs qui ont réservé cet événement
        $userIdsResult = $this->entityManager->createQueryBuilder()
            ->select('DISTINCT IDENTITY(r.user)')
            ->from(Reservation::class, 'r')
            ->where('r.evenement = :event')
            ->andWhere('r.statut = :status')
            ->andWhere('r.user IS NOT NULL')
            ->setParameter('event', $currentEvent)
            ->setParameter('status', 'acceptée')
            ->getQuery()
            ->getArrayResult();
        
        // Extraire correctement les IDs utilisateur du résultat
        $userIdArray = array_map(function($row) {
            return array_values($row)[0] ?? null;
        }, $userIdsResult);
        $userIdArray = array_filter($userIdArray);
        
        if (empty($userIdArray)) {
            return [];
        }
        
        // Récupérer les IDs des autres événements réservés par ces utilisateurs
        $eventIdsResult = $this->entityManager->createQueryBuilder()
            ->select('DISTINCT IDENTITY(r2.evenement)')
            ->from(Reservation::class, 'r2')
            ->where('r2.user IN (:users)')
            ->andWhere('r2.statut = :status')
            ->andWhere('r2.evenement != :currentEvent')
            ->setParameter('users', $userIdArray)
            ->setParameter('status', 'acceptée')
            ->setParameter('currentEvent', $currentEvent)
            ->getQuery()
            ->getArrayResult();
        
        // Extraire correctement les IDs d'événements
        return array_map(function($row) {
            return array_values($row)[0] ?? null;
        }, $eventIdsResult);
    }

    /**
     * Récupère les événements de la même catégorie
     */
    private function getEventsFromSameCategory(Evenement $currentEvent): array
    {
        $eventIds = $this->entityManager->createQueryBuilder()
            ->select('e.id')
            ->from(Evenement::class, 'e')
            ->where('e.categorie = :category')
            ->andWhere('e.id != :currentEventId')
            ->andWhere('e.date_evenement > :now')
            ->setParameter('category', $currentEvent->getCategorie())
            ->setParameter('currentEventId', $currentEvent->getId())
            ->setParameter('now', new \DateTimeImmutable())
            ->getQuery()
            ->getResult();
        
        return array_map(function($result) {
            return $result['id'] ?? null;
        }, $eventIds);
    }

    /**
     * Calcule le score de similarité pour chaque événement
     */
    private function calculateSimilarityScores(
        Evenement $currentEvent,
        array $sameCategoryIds,
        array $similarUserIds
    ): array {
        // Poids pour chaque critère
        $categoryWeight = 3.0;
        $collaborativeWeight = 2.5;
        $priceWeight = 1.5;
        
        $currentPrice = (float) $currentEvent->getPrix();
        $minPrice = $currentPrice * 0.8;
        $maxPrice = $currentPrice * 1.2;
        
        // Combiner tous les IDs potentiels
        $allPotentialIds = array_unique(array_merge($sameCategoryIds, $similarUserIds));
        
        if (empty($allPotentialIds)) {
            return $this->getFallbackRecommendations($currentEvent, $categoryWeight, $minPrice, $maxPrice);
        }
        
        $results = [];
        
        foreach ($allPotentialIds as $eventId) {
            $event = $this->entityManager->getRepository(Evenement::class)->find($eventId);
            
            if (!$event) continue;
            
            $eventDate = $event->getDateEvenement();
            if ($eventDate && $eventDate <= new \DateTimeImmutable()) {
                continue;
            }
            
            $score = 0.0;
            $reasons = [];
            
            if (in_array($eventId, $sameCategoryIds)) {
                $score += $categoryWeight;
                $reasons[] = 'same_category';
            }
            
            if (in_array($eventId, $similarUserIds)) {
                $score += $collaborativeWeight;
                $reasons[] = 'collaborative';
            }
            
            $eventPrice = (float) $event->getPrix();
            if ($eventPrice >= $minPrice && $eventPrice <= $maxPrice) {
                $score += $priceWeight;
                $reasons[] = 'similar_price';
            }
            
            if ($currentPrice > 0 && $eventPrice > 0) {
                $priceDiff = abs($currentPrice - $eventPrice) / $currentPrice;
                $priceScore = max(0, (1 - $priceDiff) * $priceWeight);
                $score += $priceScore;
            }
            
            if ($score > 0) {
                $results[] = [
                    'event' => $event,
                    'score' => $score,
                    'reasons' => $reasons
                ];
            }
        }
        
        if (count($results) < 3) {
            $existingIds = array_map(function ($r) {
                return $r['event']->getId();
            }, $results);
            $existingIds = array_values(array_filter($existingIds));
            
            $fallbacks = $this->getAdditionalRecommendations(
                $currentEvent, 
                $existingIds, 
                3 - count($results),
                $minPrice, 
                $maxPrice
            );
            
            $results = array_merge($results, $fallbacks);
        }
        
        return $results;
    }

    /**
     * Recommandations de secours basées sur la catégorie et le prix
     */
    private function getFallbackRecommendations(
        Evenement $currentEvent, 
        float $categoryWeight,
        float $minPrice,
        float $maxPrice
    ): array {
        $events = $this->entityManager->createQueryBuilder()
            ->select('e')
            ->from(Evenement::class, 'e')
            ->where('e.categorie = :category')
            ->andWhere('e.id != :currentEventId')
            ->andWhere('e.date_evenement > :now')
            ->setParameter('category', $currentEvent->getCategorie())
            ->setParameter('currentEventId', $currentEvent->getId())
            ->setParameter('now', new \DateTimeImmutable())
            ->setMaxResults(3)
            ->getQuery()
            ->getResult();
        
        return array_map(function($event) use ($categoryWeight, $minPrice, $maxPrice) {
            $reasons = ['same_category'];
            $score = $categoryWeight;
            
            $eventPrice = (float) $event->getPrix();
            if ($eventPrice >= $minPrice && $eventPrice <= $maxPrice) {
                $score += 1.5;
                $reasons[] = 'similar_price';
            }
            
            return [
                'event' => $event,
                'score' => $score,
                'reasons' => $reasons
            ];
        }, $events);
    }

    /**
     * Récupère des recommandations supplémentaires
     */
    private function getAdditionalRecommendations(
        Evenement $currentEvent,
        array $excludeIds,
        int $limit,
        float $minPrice,
        float $maxPrice
    ): array {
        $qb = $this->entityManager->createQueryBuilder()
            ->select('e')
            ->from(Evenement::class, 'e')
            ->where('e.id != :currentEventId')
            ->andWhere('e.date_evenement > :now');
        
        if (!empty($excludeIds)) {
            $qb->andWhere('e.id NOT IN (:excludeIds)')
               ->setParameter('excludeIds', $excludeIds);
        }
        
        $events = $qb->setParameter('currentEventId', $currentEvent->getId())
            ->setParameter('now', new \DateTimeImmutable())
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
        
        return array_map(function($event) use ($minPrice, $maxPrice) {
            $reasons = ['alternative'];
            $score = 1.0;
            
            $eventPrice = (float) $event->getPrix();
            if ($eventPrice >= $minPrice && $eventPrice <= $maxPrice) {
                $score += 1.0;
                $reasons[] = 'similar_price';
            }
            
            return [
                'event' => $event,
                'score' => $score,
                'reasons' => $reasons
            ];
        }, $events);
    }

    /**
     * Méthode simple pour compatibilité - Retourne les événements de la même catégorie
     */
    public function getSimpleRecommendations(Evenement $currentEvent, int $limit = 3): array
    {
        return $this->entityManager->createQueryBuilder()
            ->select('e')
            ->from(Evenement::class, 'e')
            ->where('e.categorie = :cat')
            ->andWhere('e.id != :currentId')
            ->andWhere('e.date_evenement > :now')
            ->setParameter('cat', $currentEvent->getCategorie())
            ->setParameter('currentId', $currentEvent->getId())
            ->setParameter('now', new \DateTimeImmutable())
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}

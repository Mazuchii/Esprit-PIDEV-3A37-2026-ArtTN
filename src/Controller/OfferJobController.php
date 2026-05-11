<?php

namespace App\Controller;

use App\Entity\OfferJobFavorite;
use App\Entity\OfferJob;
use App\Form\OfferJobType;
use App\Repository\DemandeJobRepository;
use App\Repository\OfferJobFavoriteRepository;
use App\Repository\OfferJobRepository;
use App\Service\GeminiOfferGeneratorService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/offer/job')]
final class OfferJobController extends AbstractController
{
    #[Route(name: 'app_offer_job_index', methods: ['GET'])]
    public function index(Request $request, OfferJobRepository $offerJobRepository, DemandeJobRepository $demandeJobRepository, OfferJobFavoriteRepository $favoriteRepository): Response
    {
        $search = trim((string) $request->query->get('q', ''));
        $salarySort = (string) $request->query->get('salary_sort', 'desc');
        $salaryDirection = $salarySort === 'asc' ? 'ASC' : 'DESC';

        $offersQb = $offerJobRepository->createQueryBuilder('o')
            ->leftJoin('o.demandeJobs', 'd')
            ->addSelect('d')
            ->orderBy('o.salaire', $salaryDirection)
            ->addOrderBy('o.id', 'DESC');

        if ($search !== '') {
            $offersQb
                ->andWhere('o.titre LIKE :search OR o.description LIKE :search')
                ->setParameter('search', '%' . $search . '%');
        }

        $candidateIds = [];
        $demandeJobs = $demandeJobRepository->findAll();
        foreach ($demandeJobs as $demandeJob) {
            if ($demandeJob->getCandidatId()) {
                $candidateIds[$demandeJob->getCandidatId()] = true;
            }
        }

        $salaryChart = $this->buildSalaryChartData($offerJobRepository->findBy([], ['id' => 'ASC']));
        $favoriteOfferIds = $this->getFavoriteOfferIds($favoriteRepository);

        return $this->render('offer_job/index.html.twig', [
            'offer_jobs' => $offersQb->getQuery()->getResult(),
            'favorite_offer_ids' => $favoriteOfferIds,
            'applied_offer_ids' => $this->getAppliedOfferIds($demandeJobRepository),
            'show_favorites' => false,
            'total_offers' => $offerJobRepository->count([]),
            'total_candidatures' => count($demandeJobs),
            'recruiters_count' => count($candidateIds),
            'offer_search' => $search,
            'salary_sort' => strtolower($salaryDirection),
            'salary_stats' => $salaryChart['salary_stats'],
            'axis_max' => $salaryChart['axis_max'],
            'axis_ticks' => $salaryChart['axis_ticks'],
        ]);
    }

    #[Route('/favoris', name: 'app_offer_job_favorites', methods: ['GET'])]
    public function favorites(OfferJobRepository $offerJobRepository, DemandeJobRepository $demandeJobRepository, OfferJobFavoriteRepository $favoriteRepository): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        $favoriteOfferIds = $this->getFavoriteOfferIds($favoriteRepository);
        $favoriteOffers = [];
        if ($favoriteOfferIds !== []) {
            $favoriteOffers = $offerJobRepository->createQueryBuilder('o')
                ->where('o.id IN (:ids)')
                ->setParameter('ids', $favoriteOfferIds)
                ->orderBy('o.id', 'DESC')
                ->getQuery()
                ->getResult();
        }

        $demandeJobs = $demandeJobRepository->findAll();
        $salaryChart = $this->buildSalaryChartData($offerJobRepository->findBy([], ['id' => 'ASC']));

        return $this->render('offer_job/index.html.twig', [
            'offer_jobs' => $favoriteOffers,
            'favorite_offer_ids' => $favoriteOfferIds,
            'applied_offer_ids' => $this->getAppliedOfferIds($demandeJobRepository),
            'show_favorites' => true,
            'total_offers' => $offerJobRepository->count([]),
            'total_candidatures' => count($demandeJobs),
            'recruiters_count' => 0,
            'offer_search' => '',
            'salary_sort' => 'desc',
            'salary_stats' => $salaryChart['salary_stats'],
            'axis_max' => $salaryChart['axis_max'],
            'axis_ticks' => $salaryChart['axis_ticks'],
        ]);
    }

    #[Route('/{id}/favorite', name: 'app_offer_job_toggle_favorite', methods: ['POST'])]
    public function toggleFavorite(Request $request, OfferJob $offerJob, OfferJobFavoriteRepository $favoriteRepository, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        if (!$this->isCsrfTokenValid('favorite_offer' . $offerJob->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_offer_job_index');
        }

        $userId = (int) $user->getId();
        $offerId = (int) $offerJob->getId();
        $favorite = $favoriteRepository->findOneBy([
            'userId' => $userId,
            'offerId' => $offerId,
        ]);

        if ($favorite instanceof OfferJobFavorite) {
            $entityManager->remove($favorite);
            $this->addFlash('success', 'Offre retiree des favoris.');
        } else {
            $favorite = (new OfferJobFavorite())
                ->setUserId($userId)
                ->setOfferId($offerId);
            $entityManager->persist($favorite);
            $this->addFlash('success', 'Offre ajoutee aux favoris.');
        }

        $entityManager->flush();

        $redirect = (string) $request->request->get('redirect_to', '');
        if ($redirect === 'favorites') {
            return $this->redirectToRoute('app_offer_job_favorites');
        }

        return $this->redirectToRoute('app_offer_job_index');
    }

    #[Route('/new', name: 'app_offer_job_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $offerJob = new OfferJob();
        $form = $this->createForm(OfferJobType::class, $offerJob);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($offerJob);
            $entityManager->flush();

            return $this->redirectToRoute('app_offer_job_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('offer_job/new.html.twig', [
            'offer_job' => $offerJob,
            'form' => $form,
        ]);
    }

    #[Route('/statistiques', name: 'app_offer_job_stats', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function statistiques(OfferJobRepository $offerJobRepository): Response
    {
        $salaryChart = $this->buildSalaryChartData($offerJobRepository->findBy([], ['id' => 'ASC']));

        return $this->render('offer_job/statistiques.html.twig', [
            'salary_stats' => $salaryChart['salary_stats'],
            'axis_max' => $salaryChart['axis_max'],
            'axis_ticks' => $salaryChart['axis_ticks'],
        ]);
    }

    #[Route('/generate-description', name: 'app_offer_job_generate_description', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function generateDescription(Request $request, GeminiOfferGeneratorService $generator): JsonResponse
    {
        $payload = json_decode((string) $request->getContent(), true);
        if (!is_array($payload)) {
            return $this->json(['success' => false, 'error' => 'Requete invalide.'], Response::HTTP_BAD_REQUEST);
        }

        if (!$this->isCsrfTokenValid('offer_ai_generate', (string) ($payload['_token'] ?? ''))) {
            return $this->json(['success' => false, 'error' => 'Token CSRF invalide.'], Response::HTTP_FORBIDDEN);
        }

        $title = trim((string) ($payload['title'] ?? ''));
        $prompt = trim((string) ($payload['prompt'] ?? ''));

        if ($title === '') {
            return $this->json(['success' => false, 'error' => 'Titre obligatoire.'], Response::HTTP_BAD_REQUEST);
        }

        $description = $generator->generate($title, $prompt);
        if ($description === null) {
            return $this->json([
                'success' => false,
                'error' => 'Gemini indisponible ou cle API manquante.',
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return $this->json([
            'success' => true,
            'description' => $description,
        ]);
    }

    /**
     * @param OfferJob[] $offers
     *
     * @return array{
     *     salary_stats: array<int, array{title: string, salary: float}>,
     *     axis_max: int,
     *     axis_ticks: int[]
     * }
     */
    private function buildSalaryChartData(array $offers): array
    {
        $maxSalary = 0.0;
        $salaryStats = array_map(static function (OfferJob $offer) use (&$maxSalary): array {
            $salary = (float) ($offer->getSalaire() ?? 0);
            $maxSalary = max($maxSalary, $salary);

            return [
                'title' => $offer->getTitre() ?? 'Sans titre',
                'salary' => $salary,
            ];
        }, $offers);

        $axisMax = max(10000, (int) (ceil($maxSalary / 2500) * 2500));

        return [
            'salary_stats' => $salaryStats,
            'axis_max' => $axisMax,
            'axis_ticks' => [
                $axisMax,
                (int) ($axisMax * 0.75),
                (int) ($axisMax * 0.5),
                (int) ($axisMax * 0.25),
                0,
            ],
        ];
    }

    /**
     * @return int[]
     */
    private function getFavoriteOfferIds(OfferJobFavoriteRepository $favoriteRepository): array
    {
        $user = $this->getUser();
        if (!$user) {
            return [];
        }

        return array_map(
            static fn (OfferJobFavorite $favorite): int => (int) $favorite->getOfferId(),
            $favoriteRepository->findBy(['userId' => (int) $user->getId()])
        );
    }

    /**
     * @return int[]
     */
    private function getAppliedOfferIds(DemandeJobRepository $demandeJobRepository): array
    {
        $user = $this->getUser();
        if (!$user) {
            return [];
        }

        $ids = [];
        foreach ($demandeJobRepository->findBy(['candidat_id' => (string) $user->getId()]) as $demandeJob) {
            $offer = $demandeJob->getOffre();
            if ($offer !== null && $offer->getId() !== null) {
                $ids[] = (int) $offer->getId();
            }
        }

        return array_values(array_unique($ids));
    }

    #[Route('/{id}', name: 'app_offer_job_show', methods: ['GET'])]
    public function show(OfferJob $offerJob, DemandeJobRepository $demandeJobRepository): Response
    {
        $userApplication = null;
        $user = $this->getUser();
        
        // Check if current user has already applied to this offer
        if ($user) {
            $userApplication = $demandeJobRepository->findOneBy([
                'candidat_id' => (string)$user->getId(),
                'offre' => $offerJob
            ]);
        }
        
        return $this->render('offer_job/show.html.twig', [
            'offer_job' => $offerJob,
            'user_application' => $userApplication,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_offer_job_edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function edit(Request $request, OfferJob $offerJob, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(OfferJobType::class, $offerJob);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_offer_job_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('offer_job/edit.html.twig', [
            'offer_job' => $offerJob,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_offer_job_delete', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(Request $request, OfferJob $offerJob, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$offerJob->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($offerJob);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_offer_job_index', [], Response::HTTP_SEE_OTHER);
    }
}

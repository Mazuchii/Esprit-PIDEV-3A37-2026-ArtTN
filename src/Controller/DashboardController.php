<?php

namespace App\Controller;

use App\Form\ProfileFormType;
use App\Repository\EvenementRepository;
use App\Repository\ProduitRepository;
use App\Repository\ReservationRepository;
use App\Repository\UserRepository;
use App\Repository\DemandeJobRepository;
use App\Repository\SponsorRepository;
use App\Entity\ForumPost;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class DashboardController extends AbstractController
{
    public function __construct(
        private UserRepository $userRepository,
        private EvenementRepository $evenementRepository,
        private ProduitRepository $produitRepository,
        private ReservationRepository $reservationRepository,
        private DemandeJobRepository $demandeJobRepository,
        private SponsorRepository $sponsorRepository,
        private EntityManagerInterface $entityManager,
        private CsrfTokenManagerInterface $csrfTokenManager,
        private UserPasswordHasherInterface $passwordHasher
    ) {}

    #[Route('/dashboard', name: 'app_dashboard')]
    public function index(Request $request): Response
    {
        $user = $this->getUser();

        if (!$user || $user->getEmail() !== 'yesminechourou@gmail.com') {
            throw new AccessDeniedException('Accès refusé. Vous n\'avez pas les permissions nécessaires.');
        }

        $section = $request->query->get('section', 'users'); // Default to 'users'

        $data = [];

        if ($section === 'produit') {
            $produitSearch = $request->query->get('produit_search', '');
            $produitSort = $request->query->get('produit_sort', 'asc');
            $qb = $this->produitRepository->createQueryBuilder('p');
            if ($produitSearch) {
                $qb->where('p.nom LIKE :search')
                   ->orWhere('p.description LIKE :search')
                   ->setParameter('search', '%' . $produitSearch . '%');
            }
            $qb->orderBy('p.id', $produitSort === 'desc' ? 'DESC' : 'ASC');
            $produits = $qb->getQuery()->getResult();
            $data['produits'] = $produits;
            $data['produit_search'] = $produitSearch;
            $data['produit_sort'] = $produitSort;
        } elseif ($section === 'users') {
            $search = $request->query->get('search', '');
            $sort = $request->query->get('sort', 'asc');
            $qb = $this->userRepository->createQueryBuilder('u');
            if ($search) {
                $qb->where('u.email LIKE :search')
                   ->orWhere('u.nom LIKE :search')
                   ->orWhere('u.prenom LIKE :search')
                   ->orWhere('u.telephone LIKE :search')
                   ->orWhere('u.adresse LIKE :search')
                   ->setParameter('search', '%' . $search . '%');
            }
            $qb->orderBy('u.id', $sort === 'desc' ? 'DESC' : 'ASC');
            $users = $qb->getQuery()->getResult();
            $data['users'] = $users;
            $data['search'] = $search;
            $data['sort'] = $sort;
        } elseif ($section === 'events') {
            $evenements = $this->evenementRepository->findAll();

            $reservationSearch = $request->query->get('reservation_search', '');
            $reservationSort = $request->query->get('reservation_sort', 'asc');
            $qbRes = $this->reservationRepository->createQueryBuilder('r');
            if ($reservationSearch) {
                $qbRes->join('r.evenement', 'e')
                      ->where('r.name LIKE :search')
                      ->orWhere('r.surname LIKE :search')
                      ->orWhere('r.mail LIKE :search')
                      ->orWhere('r.tel LIKE :search')
                      ->orWhere('e.titre LIKE :search')
                      ->setParameter('search', '%' . $reservationSearch . '%');
            }
            $qbRes->orderBy('r.id', $reservationSort === 'desc' ? 'DESC' : 'ASC');
            $reservations = $qbRes->getQuery()->getResult();

            $data['evenements'] = $evenements;
            $data['reservations'] = $reservations;
            $data['reservation_search'] = $reservationSearch;
            $data['reservation_sort'] = $reservationSort;
        } elseif ($section === 'forum') {
            $forumSearch = $request->query->get('forum_search', '');
            $forumSort = $request->query->get('forum_sort', 'asc');
            $qbForum = $this->entityManager->createQueryBuilder()
                ->select('p.id', 'p.postTitle', 'p.postContent', 'p.postViewCount', 'p.postCommentCount',
                         'a.prenom as authorPrenom', 'a.nom as authorNom',
                         'c.communityName')
                ->from(ForumPost::class, 'p')
                ->leftJoin('p.postAuthor', 'a')
                ->leftJoin('p.postCommunity', 'c');
            if ($forumSearch) {
                $qbForum->where('p.postTitle LIKE :search')
                        ->orWhere('p.postContent LIKE :search')
                        ->orWhere('a.prenom LIKE :search')
                        ->orWhere('a.nom LIKE :search')
                        ->orWhere('c.communityName LIKE :search')
                        ->setParameter('search', '%' . $forumSearch . '%');
            }
            $qbForum->orderBy('p.id', $forumSort === 'desc' ? 'DESC' : 'ASC');
            $forumPosts = $qbForum->getQuery()->getResult();

            $data['forumPosts'] = $forumPosts;
            $data['forum_search'] = $forumSearch;
            $data['forum_sort'] = $forumSort;
        } elseif ($section === 'candidatures') {
            $candidatureSearch = $request->query->get('candidature_search', '');
            $candidatureSort = $request->query->get('candidature_sort', 'asc');
            $qbCand = $this->demandeJobRepository->createQueryBuilder('d');
            if ($candidatureSearch) {
                $qbCand->leftJoin('d.offre', 'o')
                       ->where('d.candidat_id LIKE :search')
                       ->orWhere('o.titre LIKE :search')
                       ->setParameter('search', '%' . $candidatureSearch . '%');
            }
            $qbCand->orderBy('d.id', $candidatureSort === 'desc' ? 'DESC' : 'ASC');
            $candidatures = $qbCand->getQuery()->getResult();

            $data['candidatures'] = $candidatures;
            $data['candidature_search'] = $candidatureSearch;
            $data['candidature_sort'] = $candidatureSort;
        } elseif ($section === 'sponsor') {
            $sponsorSearch = $request->query->get('sponsor_search', '');
            $qbSpons = $this->sponsorRepository->createQueryBuilder('s');
            if ($sponsorSearch) {
                $qbSpons->where('s.nom LIKE :search')
                       ->orWhere('s.description LIKE :search')
                       ->orWhere('s.email LIKE :search')
                       ->orWhere('s.type LIKE :search')
                       ->setParameter('search', '%' . $sponsorSearch . '%');
            }
            $sponsors = $qbSpons->getQuery()->getResult();
            $data['sponsors'] = $sponsors;
            $data['sponsor_search'] = $sponsorSearch;
        }

        $data['section'] = $section;

        return $this->render('dashboard/index.html.twig', $data);
    }

    #[Route('/dashboard/delete/{id}', name: 'app_dashboard_delete', methods: ['POST'])]
    public function delete(int $id, Request $request): Response
    {
        $user = $this->getUser();

        if (!$user || $user->getEmail() !== 'yesminechourou@gmail.com') {
            throw new AccessDeniedException('Accès refusé. Vous n\'avez pas les permissions nécessaires.');
        }

        $token = $request->request->get('_token');
        if (!$this->csrfTokenManager->isTokenValid(new \Symfony\Component\Security\Csrf\CsrfToken('delete_user', $token))) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_dashboard');
        }

        $userToDelete = $this->userRepository->find($id);
        if (!$userToDelete) {
            $this->addFlash('error', 'Utilisateur non trouvé.');
            return $this->redirectToRoute('app_dashboard');
        }

        if ($userToDelete->getEmail() === 'yesminechourou@gmail.com') {
            $this->addFlash('error', 'Vous ne pouvez pas supprimer votre propre compte.');
            return $this->redirectToRoute('app_dashboard');
        }

        $this->entityManager->remove($userToDelete);
        $this->entityManager->flush();

        $this->addFlash('success', 'Utilisateur supprimé avec succès.');

        return $this->redirectToRoute('app_dashboard');
    }

    #[Route('/dashboard/forum/delete/{id}', name: 'app_dashboard_forum_delete', methods: ['POST'])]
    public function deleteForumPost(int $id, Request $request): Response
    {
        $user = $this->getUser();

        if (!$user || $user->getEmail() !== 'yesminechourou@gmail.com') {
            throw new AccessDeniedException('Accès refusé. Vous n\'avez pas les permissions nécessaires.');
        }

        $token = $request->request->get('_token');
        if (!$this->csrfTokenManager->isTokenValid(new \Symfony\Component\Security\Csrf\CsrfToken('delete_forum_post', $token))) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_dashboard', ['section' => 'forum']);
        }

        $post = $this->entityManager->getRepository(ForumPost::class)->find($id);
        if (!$post) {
            $this->addFlash('error', 'Post non trouvé.');
            return $this->redirectToRoute('app_dashboard', ['section' => 'forum']);
        }

        $this->entityManager->remove($post);
        $this->entityManager->flush();

        $this->addFlash('success', 'Post supprimé avec succès.');

        return $this->redirectToRoute('app_dashboard', ['section' => 'forum']);
    }

    #[Route('/profile', name: 'app_profile')]
    public function profile(Request $request): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        $form = $this->createForm(ProfileFormType::class, $user);
        $form->handleRequest($request);

        // Fetch job applications for this user
        $jobApplications = $this->demandeJobRepository->findBy(
            ['candidat_id' => (string)$user->getId()],
            ['id' => 'DESC']
        );

        // Debug: Add a test flash to check if flashes work
        $this->addFlash('success', 'Test flash - Page loaded');

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                // Handle password change
                $plainPassword = $form->get('plainPassword')->getData();
                if ($plainPassword) {
                    $hashedPassword = $this->passwordHasher->hashPassword($user, $plainPassword);
                    $user->setPassword($hashedPassword);
                }

                $this->entityManager->flush();

                $this->addFlash('success', 'Profil mis à jour avec succès.');
            } else {
                $this->addFlash('error', 'Erreur dans le formulaire. Vérifiez vos données.');
            }
        }

        return $this->render('profile/index.html.twig', [
            'profileForm' => $form->createView(),
            'jobApplications' => $jobApplications,
        ]);
    }

    #[Route('/candidatures', name: 'app_user_candidatures')]
    public function myCandidatures(): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        // Fetch job applications for this user
        $candidatures = $this->demandeJobRepository->findBy(
            ['candidat_id' => (string)$user->getId()],
            ['id' => 'DESC']
        );

        return $this->render('demande_job/my_candidatures.html.twig', [
            'candidatures' => $candidatures,
        ]);
    }
}


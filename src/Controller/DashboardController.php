<?php

namespace App\Controller;

use App\Form\ProfileFormType;
use App\Repository\EvenementRepository;
use App\Repository\ProduitRepository;
use App\Repository\ReservationRepository;
use App\Repository\UserRepository;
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
            $produits = $this->produitRepository->findAll();
            $data['produits'] = $produits;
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

    #[Route('/profile', name: 'app_profile')]
    public function profile(Request $request): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        $form = $this->createForm(ProfileFormType::class, $user);
        $form->handleRequest($request);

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
        ]);
    }
}

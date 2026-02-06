<?php

namespace App\Controller;

use App\Entity\Evenement;
use App\Form\EvenementType;
use App\Repository\EvenementRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/evenement')]
final class EvenementController extends AbstractController
{
    /**
     * PARTIE FRONT-OFFICE
     */
  #[Route('/catalogue', name: 'app_evenement_front', methods: ['GET'])]
public function catalogue(Request $request, EvenementRepository $repo): Response
{
    $searchTerm = $request->query->get('search');
    $categoryFilter = $request->query->get('category');

    // On récupère les événements en fonction de la recherche ou du filtre
    if ($searchTerm) {
        $evenements = $repo->findBySearch($searchTerm); // À créer dans le Repository ou utiliser findBy
    } elseif ($categoryFilter && $categoryFilter !== 'all') {
        $evenements = $repo->findBy(['categorie' => $categoryFilter]);
    } else {
        $evenements = $repo->findAll();
    }

    return $this->render('front/evenement/catalogue.html.twig', [
        'evenements' => $evenements,
        'searchTerm' => $searchTerm,
        'currentCategory' => $categoryFilter ?? 'all'
    ]);
}

    #[Route('/show/{id}', name: 'app_evenement_show', methods: ['GET'])]
    public function show(Evenement $evenement): Response
    {
        return $this->render('front/evenement/show.html.twig', [
            'evenement' => $evenement,
        ]);
    }

    /**
     * PARTIE BACK-OFFICE (ADMIN)
     */
    #[Route('/admin/list', name: 'app_evenement_index', methods: ['GET'])]
    public function index(EvenementRepository $evenementRepository): Response
    {
        return $this->render('admin/evenement/index.html.twig', [
            'evenements' => $evenementRepository->findAll(),
        ]);
    }

    #[Route('/admin/new', name: 'app_evenement_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        $evenement = new Evenement();
        $form = $this->createForm(EvenementType::class, $evenement);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $imageFile = $form->get('image')->getData();

            if ($imageFile) {
                // Utilisation de la méthode privée pour la cohérence
                $newFilename = $this->uploadImage($imageFile, $slugger);
                $evenement->setImage($newFilename);
            } else {
                // Valeur par défaut pour éviter l'erreur SQL "NotNull"
                $evenement->setImage('default.jpg');
            }

            $entityManager->persist($evenement);
            $entityManager->flush();

            $this->addFlash('success', 'Événement ajouté avec succès !');
            
            // On redirige vers la même page pour vider le formulaire
            return $this->redirectToRoute('app_evenement_new');
        }

        return $this->render('admin/evenement/new.html.twig', [
            'evenement' => $evenement,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/admin/{id}/edit', name: 'app_evenement_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Evenement $evenement, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        $oldImage = $evenement->getImage();
        $form = $this->createForm(EvenementType::class, $evenement);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $imageFile = $form->get('image')->getData();

            if ($imageFile) {
                $newFilename = $this->uploadImage($imageFile, $slugger);
                $evenement->setImage($newFilename);
                
                // Optionnel : Supprimer l'ancienne image du serveur ici si ce n'est pas 'default.jpg'
            } else {
                $evenement->setImage($oldImage);
            }

            $entityManager->flush();
            $this->addFlash('success', 'Mise à jour effectuée.');
            
            return $this->redirectToRoute('app_evenement_index');
        }

        return $this->render('admin/evenement/edit.html.twig', [
            'evenement' => $evenement,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/admin/{id}/delete', name: 'app_evenement_delete', methods: ['POST'])]
    public function delete(Request $request, Evenement $evenement, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$evenement->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($evenement);
            $entityManager->flush();
            $this->addFlash('success', 'L’événement a été supprimé.');
        }

        return $this->redirectToRoute('app_evenement_index');
    }

    /**
     * LOGIQUE D'UPLOAD (INTERNE ET SÉCURISÉE)
     */
    private function uploadImage($imageFile, SluggerInterface $slugger): string
    {
        $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = $slugger->slug($originalFilename);
        $newFilename = $safeFilename.'-'.uniqid().'.'.$imageFile->guessExtension();

        $destination = $this->getParameter('kernel.project_dir').'/public/uploads/evenements';

        // Crée le dossier s'il n'existe pas pour éviter les erreurs
        if (!file_exists($destination)) {
            mkdir($destination, 0777, true);
        }

        try {
            $imageFile->move($destination, $newFilename);
        } catch (FileException $e) {
            $this->addFlash('error', 'Problème lors de l\'enregistrement de l\'image.');
        }

        return $newFilename;
    }
    #[Route('/evenement/{id}/details', name: 'app_evenement_details', methods: ['GET'])]
public function details(Evenement $evenement): Response
{
   return $this->render('front/evenement/details.html.twig', [
    'evenement' => $evenement,
]);
}
}
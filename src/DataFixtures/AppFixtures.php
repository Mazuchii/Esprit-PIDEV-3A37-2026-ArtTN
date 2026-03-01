<?php

namespace App\DataFixtures;

use App\Entity\Produit;
use App\Entity\User;
use App\Entity\Evenement;
use App\Entity\OfferJob;
use App\Entity\DemandeJob;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    private UserPasswordHasherInterface $passwordHasher;

    public function __construct(UserPasswordHasherInterface $passwordHasher)
    {
        $this->passwordHasher = $passwordHasher;
    }

    public function load(ObjectManager $manager): void
    {
        // Créer un utilisateur admin
        $admin = new User();
        $admin->setEmail('yesminechourou@gmail.com');
        $admin->setNom('Chourou');
        $admin->setPrenom('Yesmine');
        $admin->setDateNaissance(new \DateTime('2004-09-17'));
        $admin->setTelephone('51199323');
        $admin->setAdresse('Ariana');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->passwordHasher->hashPassword($admin, 'admin123'));
        $manager->persist($admin);

        // Créer des produits
        $produits = [
            [
                'nom' => 'Peinture à l\'huile - Paysage',
                'prix' => 150.00,
                'description' => 'Une magnifique peinture à l\'huile représentant un paysage serein.',
                'image' => 'paysage1.jpg'
            ],
            [
                'nom' => 'Sculpture en argile - Figure humaine',
                'prix' => 200.00,
                'description' => 'Sculpture artisanale en argile représentant une figure humaine expressive.',
                'image' => 'sculpture1.jpg'
            ],
            // ... autres produits ...
        ];

        foreach ($produits as $data) {
            $produit = new Produit();
            $produit->setNom($data['nom']);
            $produit->setPrix($data['prix']);
            $produit->setDescription($data['description']);
            $produit->setImage($data['image']);
            $manager->persist($produit);
        }

        // Créer un événement
        $evenement = new Evenement();
        $evenement->setTitre('Concert de musique classique');
        $evenement->setDescription('Un magnifique concert de musique classique');
        $evenement->setDateEvenement(new \DateTimeImmutable('2024-12-25 20:00:00'));
        $evenement->setPrix(50.00);
        $evenement->setNbPlaces(100);
        $evenement->setImage('concert.jpg');
        $evenement->setCategorie('Musique');
        $evenement->setLieu('Opéra de Tunis');
        $evenement->setCreatedBy($admin);
        $manager->persist($evenement);

        // Créer des offres d'emploi
        $offres = [
            [
                'titre' => 'Développeur PHP Senior',
                'description' => 'Nous recherchons un développeur PHP expérimenté pour rejoindre notre équipe. Vous avez au minimum 5 ans d\'expérience en développement PHP/Symfony.',
                'salaire' => 2500.00
            ],
            [
                'titre' => 'Designer Graphique',
                'description' => 'Créatif et passionné par le design, vous aurez la responsabilité de créer des visuels attrayants pour nos projets artistiques.',
                'salaire' => 1800.00
            ],
            [
                'titre' => 'Community Manager',
                'description' => 'Gérez nos communautés en ligne et créez du contenu engageant pour nos plateformes sociales.',
                'salaire' => 1500.00
            ]
        ];

        $offerJobs = [];
        foreach ($offres as $data) {
            $offer = new OfferJob();
            $offer->setTitre($data['titre']);
            $offer->setDescription($data['description']);
            $offer->setSalaire($data['salaire']);
            $manager->persist($offer);
            $offerJobs[] = $offer;
        }

        // Créer des demandes d'emploi associées aux offres
        $demandes = [
            [
                'candidat_id' => 'CAND001',
                'lettre_motivation' => 'Je suis très intéressé par ce poste et je pense que mes compétences correspondent parfaitement à vos besoins.',
                'offre_index' => 0
            ],
            [
                'candidat_id' => 'CAND002',
                'lettre_motivation' => 'Avec mes 6 ans d\'expérience en PHP et Symfony, je suis certain de pouvoir contribuer efficacement à votre équipe.',
                'offre_index' => 0
            ],
            [
                'candidat_id' => 'CAND003',
                'lettre_motivation' => 'Ma passion pour le design et mon expérience dans le domaine font de moi une candidate idéale pour ce poste.',
                'offre_index' => 1
            ]
        ];

        foreach ($demandes as $data) {
            $demande = new DemandeJob();
            $demande->setCandidatId($data['candidat_id']);
            $demande->setLettreMotivation($data['lettre_motivation']);
            $demande->setOffre($offerJobs[$data['offre_index']]);
            $manager->persist($demande);
        }

        $manager->flush();
    }
}
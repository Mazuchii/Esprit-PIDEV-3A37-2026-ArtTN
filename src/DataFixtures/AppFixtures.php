<?php

namespace App\DataFixtures;

use App\Entity\Produit;
use App\Entity\User;
use App\Entity\Evenement;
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

        $manager->flush();
    }
}
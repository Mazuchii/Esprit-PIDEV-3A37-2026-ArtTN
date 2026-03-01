<?php

namespace App\Tests\Service;

use App\Entity\Produit;
use App\Service\ProduitManager;
use PHPUnit\Framework\TestCase;

class ProduitManagerTest extends TestCase
{
    private ProduitManager $manager;

    protected function setUp(): void
    {
        // Initialisation du service avant chaque test
        $this->manager = new ProduitManager();
    }

    // TEST 1 : Succès (Produit valide)
    public function testValidProduct(): void
    {
        $produit = new Produit();
        $produit->setNom('Tableau Mona Lisa');
        $produit->setPrix(150.00);

        $this->assertTrue($this->manager->validate($produit));
    }

    // TEST 2 : Succès (Produit avec prix zéro)
    public function testProductWithZeroPrice(): void
    {
        $produit = new Produit();
        $produit->setNom('Produit Gratuit');
        $produit->setPrix(0.0);

        $this->assertTrue($this->manager->validate($produit));
    }

    // TEST 3 : Erreur - Nom vide
    public function testProductWithoutName(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $produit = new Produit();
        $produit->setNom('');
        $produit->setPrix(100.00);

        $this->manager->validate($produit);
    }

    // TEST 4 : Erreur - Nom null (via réflexion)
    public function testProductWithNullName(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $produit = new Produit();
        
        // Utiliser la réflexion pour contourner le type hint
        $reflection = new \ReflectionClass($produit);
        $nomProperty = $reflection->getProperty('nom');
        $nomProperty->setAccessible(true);
        $nomProperty->setValue($produit, null);
        
        $produit->setPrix(100.00);

        $this->manager->validate($produit);
    }

    // TEST 5 : Erreur - Prix null (via réflexion)
    public function testProductWithNullPrice(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $produit = new Produit();
        $produit->setNom('Produit Valide');
        
        // Utiliser la réflexion pour contourner le type hint
        $reflection = new \ReflectionClass($produit);
        $prixProperty = $reflection->getProperty('prix');
        $prixProperty->setAccessible(true);
        $prixProperty->setValue($produit, null);

        $this->manager->validate($produit);
    }

    // TEST 6 : Erreur - Prix négatif
    public function testProductWithNegativePrice(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $produit = new Produit();
        $produit->setNom('Produit Valide');
        $produit->setPrix(-50.00);

        $this->manager->validate($produit);
    }

    // TEST 7 : Erreur - Prix négatif (zéro négatif)
    public function testProductWithNegativeZeroPrice(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $produit = new Produit();
        $produit->setNom('Produit Valide');
        $produit->setPrix(-0.01);

        $this->manager->validate($produit);
    }
}

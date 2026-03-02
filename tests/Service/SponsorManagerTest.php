<?php

namespace App\Tests\Service;

use App\Entity\Sponsor;
use App\Service\SponsorManager;
use PHPUnit\Framework\TestCase;

class SponsorManagerTest extends TestCase
{
    private SponsorManager $manager;

    protected function setUp(): void
    {
        $this->manager = new SponsorManager();
    }

    // TEST 1 : Cas valide (Succès)
    public function testSponsorIsValid(): void
    {
        $sponsor = new Sponsor();
        $sponsor->setNom('Esprit Tech');
        $sponsor->setDateCreation(new \DateTimeImmutable('today'));

        $this->assertTrue($this->manager->validate($sponsor));
    }

    // TEST 2 : Nom vide (Erreur)
    public function testNomCannotBeEmpty(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $sponsor = new Sponsor();
        $sponsor->setNom(''); 
        $this->manager->validate($sponsor);
    }

    // TEST 3 : Nom avec espaces uniquement (Erreur)
    public function testNomCannotBeWhitespace(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $sponsor = new Sponsor();
        $sponsor->setNom('   '); 
        $this->manager->validate($sponsor);
    }

    // TEST 4 : Date dans le passé (Erreur)
    public function testDateCannotBeInPast(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $sponsor = new Sponsor();
        $sponsor->setNom('Sponsor Test');
        $sponsor->setDateCreation(new \DateTimeImmutable('yesterday')); 
        $this->manager->validate($sponsor);
    }

    // TEST 5 : Date dans le futur (Succès)
    public function testFutureDateIsValid(): void
    {
        $sponsor = new Sponsor();
        $sponsor->setNom('Sponsor Futur');
        $sponsor->setDateCreation(new \DateTimeImmutable('+1 month'));
        $this->assertTrue($this->manager->validate($sponsor));
    }

    // TEST 6 : Vérification du type (Donnée valide)
    public function testSponsorTypeSet(): void
    {
        $sponsor = new Sponsor();
        $sponsor->setNom('Sponsor Type');
        $sponsor->setType('Gold');
        $sponsor->setDateCreation(new \DateTimeImmutable('today'));
        $this->assertTrue($this->manager->validate($sponsor));
    }

    // TEST 7 : Vérification Email (Logique objet)
    public function testSponsorEmailSetter(): void
    {
        $sponsor = new Sponsor();
        $sponsor->setEmail('contact@sponsor.tn');
        $this->assertEquals('contact@sponsor.tn', $sponsor->getEmail());
    }
}
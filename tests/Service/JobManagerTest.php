<?php

namespace App\Tests\Service;

use App\Entity\OfferJob;
use App\Service\JobManager;
use PHPUnit\Framework\TestCase; // Indispensable pour un test unitaire

class JobManagerTest extends TestCase
{
    private JobManager $manager;

    protected function setUp(): void
    {
        $this->manager = new JobManager();
    }

    // TEST 1 : Cas valide avec un salaire positif
    public function testJobWithSalaryIsValid(): void
    {
        $job = new OfferJob();
        $job->setTitre('Développeur Symfony');
        $job->setSalaire(3500.0);

        $this->assertTrue($this->manager->validate($job)); //
    }

    // TEST 2 : Cas valide avec un salaire à zéro (ex: Stage)
    public function testJobWithZeroSalaryIsValid(): void
    {
        $job = new OfferJob();
        $job->setTitre('Stage PFE ArtTN');
        $job->setSalaire(0.0);

        $this->assertTrue($this->manager->validate($job));
    }

    // TEST 3 : Titre vide (doit lever une exception)
    public function testEmptyTitreThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class); //
        $job = new OfferJob();
        $job->setTitre(''); 
        $this->manager->validate($job);
    }

    // TEST 4 : Salaire négatif (doit lever une exception)
    public function testNegativeSalaryThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class); //
        $job = new OfferJob();
        $job->setTitre('Expert PHP');
        $job->setSalaire(-500.0); 
        $this->manager->validate($job);
    }

    // TEST 5 : Titre composé uniquement d'espaces (Invalide)
    public function testWhitespaceTitreThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $job = new OfferJob();
        $job->setTitre('   '); 
        $this->manager->validate($job);
    }

    // TEST 6 : Vérification de la méthode __toString (Logique d'affichage)
    public function testToStringReturnsCorrectTitre(): void
    {
        $job = new OfferJob();
        $job->setTitre('Consultant IT');
        $this->assertEquals('Consultant IT', (string)$job);
    }
}
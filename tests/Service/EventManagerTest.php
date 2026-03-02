<?php

namespace App\Tests\Service;

use App\Entity\Evenement;
use App\Service\EventManager;
use PHPUnit\Framework\TestCase;

class EventManagerTest extends TestCase
{
    private EventManager $manager;

    protected function setUp(): void
    {
        $this->manager = new EventManager();
    }

    // --- TESTS DE SUCCÈS ---

    public function testEventIsValid(): void
    {
        $event = (new Evenement())
            ->setTitre('Atelier Peinture')
            ->setPrix(25.0)
            ->setNbPlaces(50);
        
        $this->assertTrue($this->manager->validate($event));
    }

    // --- TESTS DE RÈGLES MÉTIER (ERREURS) ---

    public function testPriceCannotBeZero(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $event = (new Evenement())->setPrix(0);
        $this->manager->validate($event);
    }

    public function testPriceCannotBeNegative(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $event = (new Evenement())->setPrix(-10.5);
        $this->manager->validate($event);
    }

    public function testNbPlacesMustBePositive(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $event = (new Evenement())->setPrix(10)->setNbPlaces(0);
        $this->manager->validate($event);
    }

    public function testNbPlacesCannotBeNegative(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $event = (new Evenement())->setPrix(10)->setNbPlaces(-5);
        $this->manager->validate($event);
    }

    public function testTitleIsRequired(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $event = (new Evenement())->setPrix(10)->setNbPlaces(10)->setTitre(''); 
        $this->manager->validate($event);
    }
}
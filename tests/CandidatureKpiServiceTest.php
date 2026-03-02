<?php

namespace App\Tests;

use App\Entity\DemandeJob;
use App\Entity\OfferJob;
use App\Service\CandidatureKpiService;
use PHPUnit\Framework\TestCase;

class CandidatureKpiServiceTest extends TestCase
{
    public function testBuildReturnsExpectedCoreMetrics(): void
    {
        $service = new CandidatureKpiService();

        $c1 = $this->makeCandidature(
            status: 'accepted',
            title: 'Developpeur Symfony',
            description: 'Symfony PHP API SQL',
            letter: 'Je maitrise PHP Symfony et API REST.',
            hasRdv: true
        );
        $c2 = $this->makeCandidature(
            status: 'declined',
            title: 'UX Designer',
            description: 'Figma UI UX',
            letter: 'Portfolio design et wireframe.'
        );
        $c3 = $this->makeCandidature(
            status: 'pending',
            title: 'Developpeur Symfony',
            description: 'Symfony PHP API SQL',
            letter: 'Je connais PHP et SQL.'
        );

        $kpi = $service->build([$c1, $c2, $c3]);

        $this->assertSame(3, $kpi['total']);
        $this->assertSame(1, $kpi['accepted']);
        $this->assertSame(1, $kpi['declined']);
        $this->assertSame(1, $kpi['pending']);
        $this->assertSame(2, $kpi['processed']);
        $this->assertEquals(66.7, $kpi['processing_rate']);
        $this->assertEquals(50.0, $kpi['acceptance_rate_processed']);
        $this->assertSame(1, $kpi['interview_scheduled_count']);
        $this->assertArrayHasKey('Developpeur Symfony', $kpi['top_offers']);
        $this->assertGreaterThanOrEqual(0.0, $kpi['avg_offer_match']);
    }

    public function testBuildHandlesEmptyDataset(): void
    {
        $service = new CandidatureKpiService();
        $kpi = $service->build([]);

        $this->assertSame(0, $kpi['total']);
        $this->assertSame(0, $kpi['accepted']);
        $this->assertSame(0, $kpi['declined']);
        $this->assertSame(0, $kpi['pending']);
        $this->assertEquals(0.0, $kpi['processing_rate']);
        $this->assertEquals(0.0, $kpi['acceptance_rate_processed']);
        $this->assertSame([], $kpi['top_offers']);
        $this->assertSame([], $kpi['top_missing_skills']);
    }

    private function makeCandidature(
        string $status,
        string $title,
        string $description,
        string $letter,
        bool $hasRdv = false
    ): DemandeJob {
        $offer = new OfferJob();
        $offer->setTitre($title);
        $offer->setDescription($description);

        $candidature = new DemandeJob();
        $candidature->setStatus($status);
        $candidature->setOffre($offer);
        $candidature->setLettreMotivation($letter);
        $candidature->setCvUrl('cv.pdf');
        $candidature->setCandidatId('1');
        if ($hasRdv) {
            $candidature->setRdvDate(new \DateTimeImmutable('2026-01-01 10:00:00'));
        }

        return $candidature;
    }
}


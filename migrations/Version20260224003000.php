<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260224003000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add local AI matching score fields to demande_job';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE demande_job ADD matching_score INT DEFAULT NULL, ADD matching_updated_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\'');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE demande_job DROP matching_score, DROP matching_updated_at');
    }
}

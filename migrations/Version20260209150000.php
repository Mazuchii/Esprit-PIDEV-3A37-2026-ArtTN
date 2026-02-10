<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260209150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add status column to demande_job table';
    }

    public function up(Schema $schema): void
    {
        // Add status column to demande_job table
        $this->addSql('ALTER TABLE demande_job ADD status VARCHAR(20) NOT NULL DEFAULT \'pending\'');
    }

    public function down(Schema $schema): void
    {
        // Remove status column from demande_job table
        $this->addSql('ALTER TABLE demande_job DROP COLUMN status');
    }
}

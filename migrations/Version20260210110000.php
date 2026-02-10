<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260210110000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add status column to commande table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE commande ADD status VARCHAR(20) DEFAULT \'pending\' NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE commande DROP status');
    }
}

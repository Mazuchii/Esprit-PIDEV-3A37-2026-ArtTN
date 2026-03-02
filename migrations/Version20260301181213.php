<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260301181213 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE ban CHANGE banned_until banned_until DATETIME NOT NULL');
        $this->addSql('ALTER TABLE pack DROP FOREIGN KEY `FK_97DE5E23FD02F13`');
        $this->addSql('DROP INDEX idx_4b98c0a3fd02f13 ON pack');
        $this->addSql('CREATE INDEX IDX_97DE5E23FD02F13 ON pack (evenement_id)');
        $this->addSql('ALTER TABLE pack ADD CONSTRAINT `FK_97DE5E23FD02F13` FOREIGN KEY (evenement_id) REFERENCES evenement (id)');
        $this->addSql('CREATE INDEX idx_produit_prix ON produit (prix)');
        $this->addSql('CREATE INDEX idx_produit_nom ON produit (nom)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE ban CHANGE banned_until banned_until DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE pack DROP FOREIGN KEY FK_97DE5E23FD02F13');
        $this->addSql('DROP INDEX idx_97de5e23fd02f13 ON pack');
        $this->addSql('CREATE INDEX IDX_4B98C0A3FD02F13 ON pack (evenement_id)');
        $this->addSql('ALTER TABLE pack ADD CONSTRAINT FK_97DE5E23FD02F13 FOREIGN KEY (evenement_id) REFERENCES evenement (id)');
        $this->addSql('DROP INDEX idx_produit_prix ON produit');
        $this->addSql('DROP INDEX idx_produit_nom ON produit');
    }
}

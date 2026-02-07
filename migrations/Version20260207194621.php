<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260207194621 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE commande CHANGE num num VARCHAR(255) DEFAULT NULL, CHANGE user_id user_id INT NOT NULL');
        $this->addSql('ALTER TABLE commande DROP FOREIGN KEY IF EXISTS FK_6EEAA67DA76ED395');
        $this->addSql('ALTER TABLE commande ADD CONSTRAINT FK_6EEAA67DA76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('DROP INDEX IF EXISTS idx_user_id ON commande');
        $this->addSql('CREATE INDEX IDX_6EEAA67DA76ED395 ON commande (user_id)');
        $this->addSql('ALTER TABLE commande_confirme CHANGE prix_total prix_total DOUBLE PRECISION NOT NULL');
        $this->addSql('ALTER TABLE evenement CHANGE image image VARCHAR(255) NOT NULL, CHANGE created_by_id created_by_id INT DEFAULT 1 NOT NULL, CHANGE date date_evenement DATETIME NOT NULL');
        $this->addSql('ALTER TABLE evenement RENAME INDEX fk_evenement_created_by TO IDX_B26681EB03A8386');
        $this->addSql('ALTER TABLE produit CHANGE image image VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE reservation CHANGE statut statut VARCHAR(255) NOT NULL');
        $this->addSql('ALTER TABLE reservation RENAME INDEX evenement_id TO IDX_42C84955FD02F13');
        $this->addSql('ALTER TABLE reservation RENAME INDEX user_id TO IDX_42C84955A76ED395');
        $this->addSql('ALTER TABLE user CHANGE adresse adresse VARCHAR(100) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE user CHANGE adresse adresse VARCHAR(100) NOT NULL');
        $this->addSql('ALTER TABLE reservation RENAME INDEX idx_42c84955a76ed395 TO user_id');
        $this->addSql('ALTER TABLE reservation RENAME INDEX idx_42c84955fd02f13 TO evenement_id');
        $this->addSql('ALTER TABLE reservation CHANGE statut statut VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE produit CHANGE image image VARCHAR(255) NOT NULL');
        $this->addSql('ALTER TABLE evenement RENAME INDEX idx_b26681eb03a8386 TO fk_evenement_created_by');
        $this->addSql('ALTER TABLE evenement CHANGE date_evenement date DATETIME NOT NULL, CHANGE created_by_id created_by_id INT DEFAULT NULL, CHANGE image image VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE commande_confirme CHANGE prix_total prix_total DOUBLE PRECISION DEFAULT NULL');
        $this->addSql('ALTER TABLE commande RENAME INDEX idx_6eeaa67da76ed395 TO idx_user_id');
        $this->addSql('ALTER TABLE commande DROP FOREIGN KEY FK_6EEAA67DA76ED395');
        $this->addSql('ALTER TABLE commande CHANGE user_id user_id INT DEFAULT NULL, CHANGE num num VARCHAR(255) NOT NULL');
        $this->addSql('ALTER TABLE commande ADD CONSTRAINT FK_commande_user FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_6EEAA67DDC43AF6E ON commande (num)');
    }
}

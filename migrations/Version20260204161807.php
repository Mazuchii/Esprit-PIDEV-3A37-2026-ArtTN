<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260204161807 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE demande_job (id INT AUTO_INCREMENT NOT NULL, candidat_id INT NOT NULL, cv_url VARCHAR(255) DEFAULT NULL, lettre_motivation LONGTEXT DEFAULT NULL, no VARCHAR(255) NOT NULL, offre_id INT DEFAULT NULL, INDEX IDX_83E0F9634CC8505A (offre_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE offer_job (id INT AUTO_INCREMENT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE demande_job ADD CONSTRAINT FK_83E0F9634CC8505A FOREIGN KEY (offre_id) REFERENCES offer_job (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE demande_job DROP FOREIGN KEY FK_83E0F9634CC8505A');
        $this->addSql('DROP TABLE demande_job');
        $this->addSql('DROP TABLE offer_job');
        $this->addSql('DROP TABLE messenger_messages');
    }
}

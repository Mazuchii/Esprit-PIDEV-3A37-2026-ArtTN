<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260222004926 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE siege (id INT AUTO_INCREMENT NOT NULL, numero VARCHAR(10) NOT NULL, rangee VARCHAR(10) DEFAULT NULL, categorie VARCHAR(50) NOT NULL, est_reserve TINYINT NOT NULL, reservation_id INT DEFAULT NULL, evenement_id INT NOT NULL, INDEX IDX_6706B4F7B83297E7 (reservation_id), INDEX IDX_6706B4F7FD02F13 (evenement_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE siege ADD CONSTRAINT FK_6706B4F7B83297E7 FOREIGN KEY (reservation_id) REFERENCES reservation (id)');
        $this->addSql('ALTER TABLE siege ADD CONSTRAINT FK_6706B4F7FD02F13 FOREIGN KEY (evenement_id) REFERENCES evenement (id)');
        $this->addSql('ALTER TABLE evenement ADD lat DOUBLE PRECISION NOT NULL, ADD lng DOUBLE PRECISION NOT NULL, ADD adresse VARCHAR(255) NOT NULL');
        $this->addSql('ALTER TABLE reservation ADD informations LONGTEXT DEFAULT NULL, CHANGE name name VARCHAR(255) DEFAULT NULL, CHANGE surname surname VARCHAR(255) DEFAULT NULL, CHANGE mail mail VARCHAR(255) DEFAULT NULL, CHANGE tel tel VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE siege DROP FOREIGN KEY FK_6706B4F7B83297E7');
        $this->addSql('ALTER TABLE siege DROP FOREIGN KEY FK_6706B4F7FD02F13');
        $this->addSql('DROP TABLE siege');
        $this->addSql('ALTER TABLE evenement DROP lat, DROP lng, DROP adresse');
        $this->addSql('ALTER TABLE reservation DROP informations, CHANGE name name VARCHAR(255) NOT NULL, CHANGE surname surname VARCHAR(255) NOT NULL, CHANGE mail mail VARCHAR(255) NOT NULL, CHANGE tel tel VARCHAR(255) NOT NULL');
    }
}

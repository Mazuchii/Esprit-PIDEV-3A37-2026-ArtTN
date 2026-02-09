<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260209140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create sponsor and don tables for sponsorship and donation management';
    }

    public function up(Schema $schema): void
    {
        // Create sponsor table
        $this->addSql('CREATE TABLE sponsor (
            id INT AUTO_INCREMENT NOT NULL, 
            nom VARCHAR(255) NOT NULL, 
            description LONGTEXT NOT NULL, 
            type VARCHAR(255) NOT NULL, 
            logo_url VARCHAR(255) DEFAULT NULL, 
            email VARCHAR(255) NOT NULL, 
            telephone VARCHAR(255) DEFAULT NULL, 
            site_web VARCHAR(255) DEFAULT NULL, 
            adresse VARCHAR(255) DEFAULT NULL, 
            date_creation DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', 
            statut VARCHAR(50) NOT NULL, 
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        // Create don table
        $this->addSql('CREATE TABLE don (
            id INT AUTO_INCREMENT NOT NULL, 
            sponsor_id INT NOT NULL, 
            montant DOUBLE PRECISION NOT NULL, 
            date_don DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', 
            objet_sponsoring VARCHAR(255) DEFAULT NULL, 
            status VARCHAR(20) NOT NULL DEFAULT \'pending\', 
            PRIMARY KEY(id), 
            INDEX IDX_F0C9E4ED2F783A41 (sponsor_id), 
            CONSTRAINT FK_F0C9E4ED2F783A41 FOREIGN KEY (sponsor_id) REFERENCES sponsor (id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
    }

    public function down(Schema $schema): void
    {
        // Drop don table first (foreign key constraint)
        $this->addSql('DROP TABLE IF EXISTS don');
        
        // Drop sponsor table
        $this->addSql('DROP TABLE IF EXISTS sponsor');
    }
}

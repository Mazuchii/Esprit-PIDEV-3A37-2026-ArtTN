<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260223161000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajoute l entite pack et lie les dons aux packs et evenements';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE pack (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(50) NOT NULL, montant DOUBLE PRECISION NOT NULL, avantages LONGTEXT NOT NULL, UNIQUE INDEX UNIQ_4B98C0A36C6E55B5 (nom), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE don ADD pack_id INT DEFAULT NULL, ADD evenement_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE don ADD CONSTRAINT FK_464D84A44D47E258 FOREIGN KEY (pack_id) REFERENCES pack (id)');
        $this->addSql('ALTER TABLE don ADD CONSTRAINT FK_464D84A4FD02F13 FOREIGN KEY (evenement_id) REFERENCES evenement (id)');
        $this->addSql('CREATE INDEX IDX_464D84A44D47E258 ON don (pack_id)');
        $this->addSql('CREATE INDEX IDX_464D84A4FD02F13 ON don (evenement_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE don DROP FOREIGN KEY FK_464D84A44D47E258');
        $this->addSql('ALTER TABLE don DROP FOREIGN KEY FK_464D84A4FD02F13');
        $this->addSql('DROP TABLE pack');
        $this->addSql('DROP INDEX IDX_464D84A44D47E258 ON don');
        $this->addSql('DROP INDEX IDX_464D84A4FD02F13 ON don');
        $this->addSql('ALTER TABLE don DROP pack_id, DROP evenement_id');
    }
}

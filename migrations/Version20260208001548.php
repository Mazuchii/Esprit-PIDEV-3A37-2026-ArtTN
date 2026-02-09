<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260208001548 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE evenement DROP FOREIGN KEY `FK_B26681EB03A8386`');
        $this->addSql('DROP INDEX fk_evenement_created_by ON evenement');
        $this->addSql('CREATE INDEX IDX_B26681EB03A8386 ON evenement (created_by_id)');
        $this->addSql('ALTER TABLE evenement ADD CONSTRAINT `FK_B26681EB03A8386` FOREIGN KEY (created_by_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE forum_community DROP FOREIGN KEY `FK_2529C46550E978BA`');
        $this->addSql('DROP INDEX IDX_2529C46550E978BA ON forum_community');
        $this->addSql('ALTER TABLE forum_community DROP community_creator_id');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY `FK_reservation_evenement`');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY `FK_reservation_user`');
        $this->addSql('ALTER TABLE reservation CHANGE statut statut VARCHAR(255) NOT NULL');
        $this->addSql('DROP INDEX evenement_id ON reservation');
        $this->addSql('CREATE INDEX IDX_42C84955FD02F13 ON reservation (evenement_id)');
        $this->addSql('DROP INDEX user_id ON reservation');
        $this->addSql('CREATE INDEX IDX_42C84955A76ED395 ON reservation (user_id)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT `FK_reservation_evenement` FOREIGN KEY (evenement_id) REFERENCES evenement (id)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT `FK_reservation_user` FOREIGN KEY (user_id) REFERENCES user (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE evenement DROP FOREIGN KEY FK_B26681EB03A8386');
        $this->addSql('DROP INDEX idx_b26681eb03a8386 ON evenement');
        $this->addSql('CREATE INDEX FK_evenement_created_by ON evenement (created_by_id)');
        $this->addSql('ALTER TABLE evenement ADD CONSTRAINT FK_B26681EB03A8386 FOREIGN KEY (created_by_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE forum_community ADD community_creator_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE forum_community ADD CONSTRAINT `FK_2529C46550E978BA` FOREIGN KEY (community_creator_id) REFERENCES user (id)');
        $this->addSql('CREATE INDEX IDX_2529C46550E978BA ON forum_community (community_creator_id)');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C84955FD02F13');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C84955A76ED395');
        $this->addSql('ALTER TABLE reservation CHANGE statut statut VARCHAR(255) DEFAULT \'en attente\' NOT NULL');
        $this->addSql('DROP INDEX idx_42c84955fd02f13 ON reservation');
        $this->addSql('CREATE INDEX evenement_id ON reservation (evenement_id)');
        $this->addSql('DROP INDEX idx_42c84955a76ed395 ON reservation');
        $this->addSql('CREATE INDEX user_id ON reservation (user_id)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C84955FD02F13 FOREIGN KEY (evenement_id) REFERENCES evenement (id)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C84955A76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
    }
}

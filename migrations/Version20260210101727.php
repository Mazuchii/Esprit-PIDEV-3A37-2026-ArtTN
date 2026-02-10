<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260210101727 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE messenger_messages');
        $this->addSql('ALTER TABLE commande ADD status VARCHAR(20) DEFAULT \'pending\' NOT NULL');
        $this->addSql('ALTER TABLE commande ADD CONSTRAINT FK_6EEAA67DA76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE commande_confirme ADD CONSTRAINT FK_48C434EA82EA2E54 FOREIGN KEY (commande_id) REFERENCES commande (id)');
        $this->addSql('ALTER TABLE commande_confirme ADD CONSTRAINT FK_48C434EAF347EFB FOREIGN KEY (produit_id) REFERENCES produit (id)');
        $this->addSql('ALTER TABLE demande_job CHANGE status status VARCHAR(20) DEFAULT \'pending\' NOT NULL');
        $this->addSql('ALTER TABLE demande_job ADD CONSTRAINT FK_83E0F9634CC8505A FOREIGN KEY (offre_id) REFERENCES offer_job (id)');
        $this->addSql('ALTER TABLE evenement ADD CONSTRAINT FK_B26681EB03A8386 FOREIGN KEY (created_by_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE followed_community ADD CONSTRAINT FK_5A275BF2A76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE followed_community ADD CONSTRAINT FK_5A275BF2FDA7B0BF FOREIGN KEY (community_id) REFERENCES forum_community (id)');
        $this->addSql('ALTER TABLE forum_comment ADD CONSTRAINT FK_65B81F1D1F0B124D FOREIGN KEY (comment_author_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE forum_comment ADD CONSTRAINT FK_65B81F1DB8FA613C FOREIGN KEY (comment_post_id) REFERENCES forum_post (id)');
        $this->addSql('ALTER TABLE forum_community CHANGE id id INT AUTO_INCREMENT NOT NULL');
        $this->addSql('ALTER TABLE forum_post CHANGE id id INT AUTO_INCREMENT NOT NULL');
        $this->addSql('ALTER TABLE forum_post ADD CONSTRAINT FK_996BCC5A571B8DEC FOREIGN KEY (post_author_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE forum_post ADD CONSTRAINT FK_996BCC5A569ACD6C FOREIGN KEY (post_community_id) REFERENCES forum_community (id)');
        $this->addSql('ALTER TABLE offer_job CHANGE id id INT AUTO_INCREMENT NOT NULL');
        $this->addSql('ALTER TABLE produit CHANGE id id INT AUTO_INCREMENT NOT NULL');
        $this->addSql('ALTER TABLE reservation CHANGE id id INT AUTO_INCREMENT NOT NULL');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C84955FD02F13 FOREIGN KEY (evenement_id) REFERENCES evenement (id)');
        $this->addSql('ALTER TABLE reservation ADD CONSTRAINT FK_42C84955A76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE user CHANGE id id INT AUTO_INCREMENT NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_general_ci`, headers LONGTEXT CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_general_ci`, queue_name VARCHAR(190) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_general_ci`, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_general_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('ALTER TABLE commande DROP FOREIGN KEY FK_6EEAA67DA76ED395');
        $this->addSql('ALTER TABLE commande DROP status');
        $this->addSql('ALTER TABLE commande_confirme DROP FOREIGN KEY FK_48C434EA82EA2E54');
        $this->addSql('ALTER TABLE commande_confirme DROP FOREIGN KEY FK_48C434EAF347EFB');
        $this->addSql('ALTER TABLE demande_job DROP FOREIGN KEY FK_83E0F9634CC8505A');
        $this->addSql('ALTER TABLE demande_job CHANGE status status VARCHAR(50) NOT NULL');
        $this->addSql('ALTER TABLE evenement DROP FOREIGN KEY FK_B26681EB03A8386');
        $this->addSql('ALTER TABLE followed_community DROP FOREIGN KEY FK_5A275BF2A76ED395');
        $this->addSql('ALTER TABLE followed_community DROP FOREIGN KEY FK_5A275BF2FDA7B0BF');
        $this->addSql('ALTER TABLE forum_comment DROP FOREIGN KEY FK_65B81F1D1F0B124D');
        $this->addSql('ALTER TABLE forum_comment DROP FOREIGN KEY FK_65B81F1DB8FA613C');
        $this->addSql('ALTER TABLE forum_community CHANGE id id INT NOT NULL');
        $this->addSql('ALTER TABLE forum_post DROP FOREIGN KEY FK_996BCC5A571B8DEC');
        $this->addSql('ALTER TABLE forum_post DROP FOREIGN KEY FK_996BCC5A569ACD6C');
        $this->addSql('ALTER TABLE forum_post CHANGE id id INT NOT NULL');
        $this->addSql('ALTER TABLE offer_job CHANGE id id INT NOT NULL');
        $this->addSql('ALTER TABLE produit CHANGE id id INT NOT NULL');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C84955FD02F13');
        $this->addSql('ALTER TABLE reservation DROP FOREIGN KEY FK_42C84955A76ED395');
        $this->addSql('ALTER TABLE reservation CHANGE id id INT NOT NULL');
        $this->addSql('ALTER TABLE user CHANGE id id INT NOT NULL');
    }
}

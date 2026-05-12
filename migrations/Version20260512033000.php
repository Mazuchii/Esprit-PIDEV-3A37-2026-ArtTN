<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260512033000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Allow product orders to use the PENDING_PAYMENT status.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE orders MODIFY status VARCHAR(50) DEFAULT 'PENDING'");
        $this->addSql("UPDATE orders SET status = 'PENDING_PAYMENT' WHERE (status IS NULL OR status = '') AND payment_method = 'Stripe Payment Link'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("UPDATE orders SET status = 'PENDING' WHERE status = 'PENDING_PAYMENT'");
        $this->addSql("ALTER TABLE orders MODIFY status ENUM('PENDING','CONFIRMED','SHIPPED','DELIVERED','CANCELLED') DEFAULT 'PENDING'");
    }
}

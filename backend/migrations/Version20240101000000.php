<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20240101000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create currencies, currency_rates, and settings tables';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE currencies (
            id INT AUTO_INCREMENT NOT NULL,
            code VARCHAR(10) NOT NULL,
            char_code VARCHAR(10) NOT NULL,
            name VARCHAR(255) NOT NULL,
            nominal INT NOT NULL,
            is_enabled_for_import TINYINT(1) NOT NULL DEFAULT 1,
            is_enabled_for_widget TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            UNIQUE INDEX UNIQ_37C44693477702 (code),
            UNIQUE INDEX UNIQ_37C44693_CHARCODE (char_code),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE currency_rates (
            id INT AUTO_INCREMENT NOT NULL,
            currency_id INT NOT NULL,
            rate_date DATE NOT NULL COMMENT \'(DC2Type:date_immutable)\',
            nominal INT NOT NULL,
            value NUMERIC(15, 6) NOT NULL,
            normalized_value NUMERIC(15, 6) NOT NULL,
            created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            INDEX IDX_6A3B365438248176 (currency_id),
            UNIQUE INDEX uq_currency_rate_date (currency_id, rate_date),
            PRIMARY KEY(id),
            CONSTRAINT FK_6A3B365438248176 FOREIGN KEY (currency_id) REFERENCES currencies (id) ON DELETE CASCADE
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE settings (
            id INT AUTO_INCREMENT NOT NULL,
            `key` VARCHAR(100) NOT NULL,
            value TEXT NOT NULL,
            created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            UNIQUE INDEX UNIQ_E545A0C58A90ABA9 (`key`),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE currency_rates');
        $this->addSql('DROP TABLE currencies');
        $this->addSql('DROP TABLE settings');
    }
}

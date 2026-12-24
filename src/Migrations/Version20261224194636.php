<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261224194636 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE board ADD COLUMN hidden_fields CLOB DEFAULT \'[]\' NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('CREATE TEMPORARY TABLE __temp__board AS SELECT id, name, description, deleted_at, created_at, updated_at, owner_id FROM board');
        $this->addSql('DROP TABLE board');
        $this->addSql('CREATE TABLE board (id BLOB NOT NULL, name VARCHAR(255) NOT NULL, description CLOB DEFAULT NULL, deleted_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, owner_id BLOB NOT NULL, PRIMARY KEY (id), CONSTRAINT FK_58562B477E3C61F9 FOREIGN KEY (owner_id) REFERENCES "user" (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('INSERT INTO board (id, name, description, deleted_at, created_at, updated_at, owner_id) SELECT id, name, description, deleted_at, created_at, updated_at, owner_id FROM __temp__board');
        $this->addSql('DROP TABLE __temp__board');
        $this->addSql('CREATE INDEX IDX_58562B477E3C61F9 ON board (owner_id)');
    }
}

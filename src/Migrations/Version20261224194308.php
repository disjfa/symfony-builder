<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261224194308 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE task ADD COLUMN start_date DATE DEFAULT NULL');
        $this->addSql('ALTER TABLE task ADD COLUMN due_date DATE DEFAULT NULL');
        $this->addSql('ALTER TABLE task ADD COLUMN estimate DOUBLE PRECISION DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('CREATE TEMPORARY TABLE __temp__task AS SELECT id, title, description, position, closed_at, deleted_at, created_at, updated_at, swimlane_id FROM task');
        $this->addSql('DROP TABLE task');
        $this->addSql('CREATE TABLE task (id BLOB NOT NULL, title VARCHAR(255) NOT NULL, description CLOB DEFAULT NULL, position INTEGER NOT NULL, closed_at DATETIME DEFAULT NULL, deleted_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, swimlane_id BLOB NOT NULL, PRIMARY KEY (id), CONSTRAINT FK_527EDB259FB8B13B FOREIGN KEY (swimlane_id) REFERENCES swimlane (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('INSERT INTO task (id, title, description, position, closed_at, deleted_at, created_at, updated_at, swimlane_id) SELECT id, title, description, position, closed_at, deleted_at, created_at, updated_at, swimlane_id FROM __temp__task');
        $this->addSql('DROP TABLE __temp__task');
        $this->addSql('CREATE INDEX IDX_527EDB259FB8B13B ON task (swimlane_id)');
    }
}

<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261224193705 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE board (id BLOB NOT NULL, name VARCHAR(255) NOT NULL, description CLOB DEFAULT NULL, deleted_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, owner_id BLOB NOT NULL, PRIMARY KEY (id), CONSTRAINT FK_58562B477E3C61F9 FOREIGN KEY (owner_id) REFERENCES "user" (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_58562B477E3C61F9 ON board (owner_id)');
        $this->addSql('CREATE TABLE board_member (board_id BLOB NOT NULL, user_id BLOB NOT NULL, PRIMARY KEY (board_id, user_id), CONSTRAINT FK_DCFABEDFE7EC5785 FOREIGN KEY (board_id) REFERENCES board (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_DCFABEDFA76ED395 FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_DCFABEDFE7EC5785 ON board_member (board_id)');
        $this->addSql('CREATE INDEX IDX_DCFABEDFA76ED395 ON board_member (user_id)');
        $this->addSql('CREATE TABLE board_tag (board_id BLOB NOT NULL, tag_id BLOB NOT NULL, PRIMARY KEY (board_id, tag_id), CONSTRAINT FK_F56844E8E7EC5785 FOREIGN KEY (board_id) REFERENCES board (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_F56844E8BAD26311 FOREIGN KEY (tag_id) REFERENCES tag (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_F56844E8E7EC5785 ON board_tag (board_id)');
        $this->addSql('CREATE INDEX IDX_F56844E8BAD26311 ON board_tag (tag_id)');
        $this->addSql('CREATE TABLE swimlane (id BLOB NOT NULL, name VARCHAR(100) NOT NULL, position INTEGER NOT NULL, closed BOOLEAN NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, board_id BLOB NOT NULL, PRIMARY KEY (id), CONSTRAINT FK_DE287083E7EC5785 FOREIGN KEY (board_id) REFERENCES board (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_DE287083E7EC5785 ON swimlane (board_id)');
        $this->addSql('CREATE TABLE task (id BLOB NOT NULL, title VARCHAR(255) NOT NULL, description CLOB DEFAULT NULL, position INTEGER NOT NULL, closed_at DATETIME DEFAULT NULL, deleted_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, swimlane_id BLOB NOT NULL, PRIMARY KEY (id), CONSTRAINT FK_527EDB259FB8B13B FOREIGN KEY (swimlane_id) REFERENCES swimlane (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_527EDB259FB8B13B ON task (swimlane_id)');
        $this->addSql('CREATE TABLE task_tag (task_id BLOB NOT NULL, tag_id BLOB NOT NULL, PRIMARY KEY (task_id, tag_id), CONSTRAINT FK_6C0B4F048DB60186 FOREIGN KEY (task_id) REFERENCES task (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_6C0B4F04BAD26311 FOREIGN KEY (tag_id) REFERENCES tag (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_6C0B4F048DB60186 ON task_tag (task_id)');
        $this->addSql('CREATE INDEX IDX_6C0B4F04BAD26311 ON task_tag (tag_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE board');
        $this->addSql('DROP TABLE board_member');
        $this->addSql('DROP TABLE board_tag');
        $this->addSql('DROP TABLE swimlane');
        $this->addSql('DROP TABLE task');
        $this->addSql('DROP TABLE task_tag');
    }
}

<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260101160000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add createdBy, location fields to Event and reservations relationship';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE event ADD location VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE event ADD created_by_id INT');
        
        // Get first admin user or create one
        $this->addSql("UPDATE event SET created_by_id = (SELECT id FROM user LIMIT 1) WHERE created_by_id IS NULL");
        
        // Now make it NOT NULL with foreign key
        $this->addSql('ALTER TABLE event MODIFY created_by_id INT NOT NULL');
        $this->addSql('ALTER TABLE event ADD CONSTRAINT FK_3BAE0AA7B03B09 FOREIGN KEY (created_by_id) REFERENCES user (id)');
        $this->addSql('CREATE INDEX IDX_3BAE0AA7B03B09 ON event (created_by_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE event DROP FOREIGN KEY FK_3BAE0AA7B03B09');
        $this->addSql('DROP INDEX IDX_3BAE0AA7B03B09 ON event');
        $this->addSql('ALTER TABLE event DROP location');
        $this->addSql('ALTER TABLE event DROP created_by_id');
    }
}

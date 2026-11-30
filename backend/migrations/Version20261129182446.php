<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261129182446 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE alerte_place (id INT AUTO_INCREMENT NOT NULL, cree_le DATETIME NOT NULL, utilisateur_id INT NOT NULL, seance_id INT NOT NULL, UNIQUE INDEX UNIQ_C504244AFB88E14FE3797A94 (utilisateur_id, seance_id), INDEX IDX_C504244AFB88E14F (utilisateur_id), INDEX IDX_C504244AE3797A94 (seance_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE alerte_place ADD CONSTRAINT FK_C504244AFB88E14F FOREIGN KEY (utilisateur_id) REFERENCES utilisateur (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE alerte_place ADD CONSTRAINT FK_C504244AE3797A94 FOREIGN KEY (seance_id) REFERENCES seance (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE alerte_place DROP FOREIGN KEY FK_C504244AFB88E14F');
        $this->addSql('ALTER TABLE alerte_place DROP FOREIGN KEY FK_C504244AE3797A94');
        $this->addSql('DROP TABLE alerte_place');
    }
}

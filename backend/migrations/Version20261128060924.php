<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261128060924 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE cinema (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(255) NOT NULL, adresse VARCHAR(255) NOT NULL, ville VARCHAR(100) NOT NULL, latitude DOUBLE PRECISION DEFAULT NULL, longitude DOUBLE PRECISION DEFAULT NULL, nombre_salles INT NOT NULL, tarif_plein_centimes INT NOT NULL, tarif_reduit_centimes INT NOT NULL, services JSON NOT NULL, photo_chemin VARCHAR(255) DEFAULT NULL, gerant_id INT NOT NULL, INDEX IDX_D48304B4A500A924 (gerant_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE cinema ADD CONSTRAINT FK_D48304B4A500A924 FOREIGN KEY (gerant_id) REFERENCES utilisateur (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE cinema DROP FOREIGN KEY FK_D48304B4A500A924');
        $this->addSql('DROP TABLE cinema');
    }
}

<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261129181617 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE alerte_film (id INT AUTO_INCREMENT NOT NULL, latitude DOUBLE PRECISION NOT NULL, longitude DOUBLE PRECISION NOT NULL, rayon_km INT NOT NULL, cree_le DATETIME NOT NULL, utilisateur_id INT NOT NULL, film_id INT NOT NULL, UNIQUE INDEX UNIQ_90DA1D19FB88E14F567F5183 (utilisateur_id, film_id), INDEX IDX_90DA1D19FB88E14F (utilisateur_id), INDEX IDX_90DA1D19567F5183 (film_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE alerte_film ADD CONSTRAINT FK_90DA1D19FB88E14F FOREIGN KEY (utilisateur_id) REFERENCES utilisateur (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE alerte_film ADD CONSTRAINT FK_90DA1D19567F5183 FOREIGN KEY (film_id) REFERENCES film (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE alerte_film DROP FOREIGN KEY FK_90DA1D19FB88E14F');
        $this->addSql('ALTER TABLE alerte_film DROP FOREIGN KEY FK_90DA1D19567F5183');
        $this->addSql('DROP TABLE alerte_film');
    }
}

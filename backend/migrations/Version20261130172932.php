<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261130172932 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE reinitialisation_mot_de_passe (id INT AUTO_INCREMENT NOT NULL, jeton_hache VARCHAR(64) NOT NULL, expire_le DATETIME NOT NULL, cree_le DATETIME NOT NULL, utilisateur_id INT NOT NULL, UNIQUE INDEX UNIQ_3F6947519C52B0DB (jeton_hache), INDEX IDX_3F694751FB88E14F (utilisateur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE reinitialisation_mot_de_passe ADD CONSTRAINT FK_3F694751FB88E14F FOREIGN KEY (utilisateur_id) REFERENCES utilisateur (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE reinitialisation_mot_de_passe DROP FOREIGN KEY FK_3F694751FB88E14F');
        $this->addSql('DROP TABLE reinitialisation_mot_de_passe');
    }
}

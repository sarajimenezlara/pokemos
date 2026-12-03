<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261123120850 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE pokemon DROP INDEX IDX_62DC90F3FB08EDF6, ADD UNIQUE INDEX UNIQ_TRAINER (trainer_id)');
        $this->addSql('DROP INDEX UNIQ_TRAINER_POKEDEX ON pokemon');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE pokemon DROP INDEX UNIQ_TRAINER, ADD INDEX IDX_62DC90F3FB08EDF6 (trainer_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_TRAINER_POKEDEX ON pokemon (trainer_id, pokedex_id)');
    }
}

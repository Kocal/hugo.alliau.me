<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Stores the ISO 3166-1 alpha-2 country code of each place, used to find its continent.
 *
 * Existing places only have a country name, in French: their code is filled from that name. A country missing from the list keeps a null code.
 */
final class Version20261228065634 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add the country code of places, filled from their country name';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE place ADD address_country_code VARCHAR(2) DEFAULT NULL');
        $this->addSql(<<<'SQL'
            UPDATE place
            SET address_country_code = country.code
            FROM (VALUES
                ('Allemagne', 'DE'),
                ('Autriche', 'AT'),
                ('Canada', 'CA'),
                ('Corée du Sud', 'KR'),
                ('Espagne', 'ES'),
                ('États-Unis', 'US'),
                ('France', 'FR'),
                ('Irlande', 'IE'),
                ('Italie', 'IT'),
                ('Japon', 'JP'),
                ('Pays-Bas', 'NL'),
                ('Pologne', 'PL'),
                ('Royaume-Uni', 'GB'),
                ('Suisse', 'CH'),
                ('Tchéquie', 'CZ'),
                ('Vatican', 'VA')
            ) AS country (name, code)
            WHERE place.address_country = country.name
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE place DROP address_country_code');
    }
}

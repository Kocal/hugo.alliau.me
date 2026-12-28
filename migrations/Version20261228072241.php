<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Creates the whole schema on SQLite.
 *
 * It replaces the PostgreSQL migrations, which SQLite cannot run. The data was copied separately from the PostgreSQL database.
 */
final class Version20261228072241 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the SQLite schema';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE blog_post (id CHAR(36) NOT NULL, title VARCHAR(255) NOT NULL, slug VARCHAR(255) NOT NULL, description VARCHAR(255) NOT NULL, content CLOB NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, published_at DATETIME DEFAULT NULL, tags CLOB NOT NULL, status VARCHAR(255) DEFAULT \'draft\' NOT NULL, locale VARCHAR(5) DEFAULT \'en\' NOT NULL, seo_dependencies CLOB NOT NULL, seo_proficiency_level VARCHAR(255) DEFAULT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_BA5AE01D989D9B62 ON blog_post (slug)');
        $this->addSql('CREATE INDEX IDX_BA5AE01D7B00651CE0D4FDE1 ON blog_post (status, published_at)');
        $this->addSql('CREATE TABLE cv_professional_experience (id CHAR(36) NOT NULL, company VARCHAR(255) NOT NULL, url VARCHAR(255) NOT NULL, start_date DATE NOT NULL, end_date DATE DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE TABLE cv_professional_experience_translation (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, locale VARCHAR(5) NOT NULL, job_name VARCHAR(255) NOT NULL, description CLOB NOT NULL, badges CLOB NOT NULL, experience_id CHAR(36) NOT NULL, CONSTRAINT FK_DDAB983B46E90E27 FOREIGN KEY (experience_id) REFERENCES cv_professional_experience (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_DDAB983B46E90E274180C698 ON cv_professional_experience_translation (experience_id, locale)');
        $this->addSql('CREATE INDEX IDX_DDAB983B46E90E27 ON cv_professional_experience_translation (experience_id)');
        $this->addSql('CREATE TABLE cv_project (id CHAR(36) NOT NULL, name VARCHAR(255) NOT NULL, url VARCHAR(255) NOT NULL, date DATE NOT NULL, tech_stack CLOB NOT NULL, visible BOOLEAN DEFAULT 0 NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE TABLE cv_project_translation (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, locale VARCHAR(5) NOT NULL, description CLOB NOT NULL, project_id CHAR(36) NOT NULL, CONSTRAINT FK_27FD24E166D1F9C FOREIGN KEY (project_id) REFERENCES cv_project (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_27FD24E166D1F9C4180C698 ON cv_project_translation (project_id, locale)');
        $this->addSql('CREATE INDEX IDX_27FD24E166D1F9C ON cv_project_translation (project_id)');
        $this->addSql('CREATE TABLE place (id CHAR(36) NOT NULL, types CLOB NOT NULL, google_maps_url VARCHAR(255) NOT NULL, icon_mask_uri VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, address_formatted_address VARCHAR(255) DEFAULT NULL, address_name VARCHAR(100) NOT NULL, address_city VARCHAR(100) NOT NULL, address_country VARCHAR(40) NOT NULL, address_country_code VARCHAR(2) DEFAULT NULL, address_coordinates CLOB NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE TABLE recipe (id CHAR(36) NOT NULL, name VARCHAR(255) NOT NULL, slug VARCHAR(255) NOT NULL, description VARCHAR(255) DEFAULT NULL, type VARCHAR(255) NOT NULL, locale VARCHAR(5) DEFAULT \'fr\' NOT NULL, servings SMALLINT DEFAULT 4 NOT NULL, content CLOB NOT NULL, source_label VARCHAR(255) DEFAULT NULL, source_url VARCHAR(255) DEFAULT NULL, visible BOOLEAN DEFAULT 0 NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_DA88B137989D9B62 ON recipe (slug)');
        $this->addSql('CREATE INDEX IDX_DA88B1374180C6987AB0E859 ON recipe (locale, visible)');
        $this->addSql('CREATE TABLE "user" (id CHAR(36) NOT NULL, username VARCHAR(30) NOT NULL, roles CLOB NOT NULL, password VARCHAR(255) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_IDENTIFIER_USERNAME ON "user" (username)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE blog_post');
        $this->addSql('DROP TABLE cv_professional_experience');
        $this->addSql('DROP TABLE cv_professional_experience_translation');
        $this->addSql('DROP TABLE cv_project');
        $this->addSql('DROP TABLE cv_project_translation');
        $this->addSql('DROP TABLE place');
        $this->addSql('DROP TABLE recipe');
        $this->addSql('DROP TABLE "user"');
    }
}

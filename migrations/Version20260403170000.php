<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260403170000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create TravelMate event management schema';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE evenement (id INT AUTO_INCREMENT NOT NULL, titre VARCHAR(180) NOT NULL, description LONGTEXT NOT NULL, date_evenement DATE NOT NULL, heure TIME NOT NULL, prix NUMERIC(10, 2) NOT NULL, categorie VARCHAR(50) NOT NULL, image VARCHAR(255) DEFAULT NULL, budget_previsionnel NUMERIC(12, 2) DEFAULT NULL, seuil_alerte_budgetaire INT NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE planning_event (id INT AUTO_INCREMENT NOT NULL, evenement_id INT NOT NULL, date_session DATE NOT NULL, heure_debut TIME NOT NULL, heure_fin TIME NOT NULL, places_restantes INT NOT NULL, etat VARCHAR(20) NOT NULL, capacite INT NOT NULL, INDEX IDX_C5C25A52FD02F13 (evenement_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE promotion (id INT AUTO_INCREMENT NOT NULL, evenement_id INT NOT NULL, reduction_pourcentage INT NOT NULL, date_debut DATE NOT NULL, date_fin DATE NOT NULL, INDEX IDX_C11D7DD2FD02F13 (evenement_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE reservation_event (id INT AUTO_INCREMENT NOT NULL, evenement_id INT NOT NULL, quantite INT NOT NULL, prix_unitaire_base NUMERIC(10, 2) NOT NULL, reduction_appliquee INT NOT NULL, prix_unitaire_final NUMERIC(10, 2) NOT NULL, total_paye NUMERIC(10, 2) NOT NULL, date_reservation DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', code_ticket VARCHAR(50) NOT NULL, INDEX IDX_8A6427ECFD02F13 (evenement_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE budget_depense (id INT AUTO_INCREMENT NOT NULL, evenement_id INT NOT NULL, categorie VARCHAR(120) NOT NULL, montant NUMERIC(10, 2) NOT NULL, commentaire LONGTEXT DEFAULT NULL, date_depense DATE NOT NULL, INDEX IDX_E9A38BF4FD02F13 (evenement_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE check_in_event (id INT AUTO_INCREMENT NOT NULL, evenement_id INT NOT NULL, reservation_id INT DEFAULT NULL, code_ticket VARCHAR(50) NOT NULL, quantite_check_in INT NOT NULL, statut VARCHAR(20) NOT NULL, agent VARCHAR(120) NOT NULL, note LONGTEXT DEFAULT NULL, date_check_in DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_BF662C3AFD02F13 (evenement_id), INDEX IDX_BF662C3AB83297E7 (reservation_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE pricing_snapshot (id INT AUTO_INCREMENT NOT NULL, evenement_id INT NOT NULL, current_price NUMERIC(10, 2) NOT NULL, fill_rate NUMERIC(5, 2) NOT NULL, days_before_event INT NOT NULL, recent_reservations INT NOT NULL, active_promotion TINYINT(1) NOT NULL, reserved_tickets INT NOT NULL, remaining_seats INT NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_70EBAA14FD02F13 (evenement_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE pricing_recommendation (id INT AUTO_INCREMENT NOT NULL, snapshot_id INT NOT NULL, recommended_price NUMERIC(10, 2) NOT NULL, confidence_level VARCHAR(20) NOT NULL, reasoning LONGTEXT NOT NULL, estimated_revenue_impact NUMERIC(10, 2) NOT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', applied_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_47BCAFA64BD2A4C0 (snapshot_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE planning_event ADD CONSTRAINT FK_C5C25A52FD02F13 FOREIGN KEY (evenement_id) REFERENCES evenement (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE promotion ADD CONSTRAINT FK_C11D7DD2FD02F13 FOREIGN KEY (evenement_id) REFERENCES evenement (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE reservation_event ADD CONSTRAINT FK_8A6427ECFD02F13 FOREIGN KEY (evenement_id) REFERENCES evenement (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE budget_depense ADD CONSTRAINT FK_E9A38BF4FD02F13 FOREIGN KEY (evenement_id) REFERENCES evenement (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE check_in_event ADD CONSTRAINT FK_BF662C3AFD02F13 FOREIGN KEY (evenement_id) REFERENCES evenement (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE check_in_event ADD CONSTRAINT FK_BF662C3AB83297E7 FOREIGN KEY (reservation_id) REFERENCES reservation_event (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE pricing_snapshot ADD CONSTRAINT FK_70EBAA14FD02F13 FOREIGN KEY (evenement_id) REFERENCES evenement (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE pricing_recommendation ADD CONSTRAINT FK_47BCAFA64BD2A4C0 FOREIGN KEY (snapshot_id) REFERENCES pricing_snapshot (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE planning_event DROP FOREIGN KEY FK_C5C25A52FD02F13');
        $this->addSql('ALTER TABLE promotion DROP FOREIGN KEY FK_C11D7DD2FD02F13');
        $this->addSql('ALTER TABLE reservation_event DROP FOREIGN KEY FK_8A6427ECFD02F13');
        $this->addSql('ALTER TABLE budget_depense DROP FOREIGN KEY FK_E9A38BF4FD02F13');
        $this->addSql('ALTER TABLE check_in_event DROP FOREIGN KEY FK_BF662C3AFD02F13');
        $this->addSql('ALTER TABLE check_in_event DROP FOREIGN KEY FK_BF662C3AB83297E7');
        $this->addSql('ALTER TABLE pricing_snapshot DROP FOREIGN KEY FK_70EBAA14FD02F13');
        $this->addSql('ALTER TABLE pricing_recommendation DROP FOREIGN KEY FK_47BCAFA64BD2A4C0');
        $this->addSql('DROP TABLE pricing_recommendation');
        $this->addSql('DROP TABLE pricing_snapshot');
        $this->addSql('DROP TABLE check_in_event');
        $this->addSql('DROP TABLE budget_depense');
        $this->addSql('DROP TABLE reservation_event');
        $this->addSql('DROP TABLE promotion');
        $this->addSql('DROP TABLE planning_event');
        $this->addSql('DROP TABLE evenement');
    }
}

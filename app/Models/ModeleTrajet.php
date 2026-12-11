<?php

namespace App\Models;

use App\Database\Database;
use App\Support\OptionsListe;
use PDO;

class ModeleTrajet
{
    private PDO $connexion;

    public function __construct()
    {
        $this->connexion = Database::getConnection();
    }

    public function obtenirTous(array $options = [], int $limite = 10, int $decalage = 0): array
    {
        [$conditions, $parametres] = $this->construireConditionsListe($options);
        $ordreAutorise = [
            'date' => 'trajets.date_depart',
            'depart' => 'gare_depart.ville COLLATE NOCASE, gare_depart.nom COLLATE NOCASE',
            'arrivee' => 'gare_arrivee.ville COLLATE NOCASE, gare_arrivee.nom COLLATE NOCASE',
            'vehicule' => 'vehicules.immatriculation COLLATE NOCASE',
            'statut' => 'trajets.statut COLLATE NOCASE',
        ];
        $ordre = $ordreAutorise[$options['tri'] ?? 'date'] ?? $ordreAutorise['date'];
        $sens = ($options['sens'] ?? 'asc') === 'desc' ? 'DESC' : 'ASC';
        $requete = $this->connexion->prepare(
            'SELECT
                trajets.id,
                trajets.date_depart,
                trajets.statut,
                gare_depart.nom AS nom_gare_depart,
                gare_depart.ville AS ville_depart,
                gare_arrivee.nom AS nom_gare_arrivee,
                gare_arrivee.ville AS ville_arrivee,
                vehicules.immatriculation
            FROM trajets
            INNER JOIN lignes ON lignes.id = trajets.ligne_id
            INNER JOIN gares AS gare_depart ON gare_depart.id = lignes.gare_depart_id
            INNER JOIN gares AS gare_arrivee ON gare_arrivee.id = lignes.gare_arrivee_id
            INNER JOIN vehicules ON vehicules.id = trajets.vehicule_id
            WHERE ' . $conditions . '
            ORDER BY ' . $ordre . ' ' . $sens . ',
                trajets.id ' . $sens . '
            LIMIT :limite OFFSET :decalage'
        );
        foreach ($parametres as $nom => $valeur) {
            $requete->bindValue($nom, $valeur);
        }
        $requete->bindValue(':limite', max(1, $limite), PDO::PARAM_INT);
        $requete->bindValue(':decalage', max(0, $decalage), PDO::PARAM_INT);
        $requete->execute();

        return $requete->fetchAll();
    }

    public function compterTous(array $options = []): int
    {
        [$conditions, $parametres] = $this->construireConditionsListe($options);
        $requete = $this->connexion->prepare(
            'SELECT COUNT(*)
            FROM trajets
            INNER JOIN lignes ON lignes.id = trajets.ligne_id
            INNER JOIN gares AS gare_depart ON gare_depart.id = lignes.gare_depart_id
            INNER JOIN gares AS gare_arrivee ON gare_arrivee.id = lignes.gare_arrivee_id
            INNER JOIN vehicules ON vehicules.id = trajets.vehicule_id
            WHERE ' . $conditions
        );
        $requete->execute($parametres);

        return (int) $requete->fetchColumn();
    }

    public function obtenirParId(int $id): ?array
    {
        $requete = $this->connexion->prepare(
            'SELECT
                trajets.id,
                trajets.ligne_id,
                trajets.vehicule_id,
                trajets.chauffeur_id,
                trajets.date_depart,
                trajets.statut,
                gare_depart.nom AS nom_gare_depart,
                gare_depart.ville AS ville_depart,
                gare_arrivee.nom AS nom_gare_arrivee,
                gare_arrivee.ville AS ville_arrivee,
                vehicules.immatriculation,
                vehicules.capacite,
                chauffeurs.nom AS nom_chauffeur
            FROM trajets
            INNER JOIN lignes ON lignes.id = trajets.ligne_id
            INNER JOIN gares AS gare_depart ON gare_depart.id = lignes.gare_depart_id
            INNER JOIN gares AS gare_arrivee ON gare_arrivee.id = lignes.gare_arrivee_id
            INNER JOIN vehicules ON vehicules.id = trajets.vehicule_id
            INNER JOIN chauffeurs ON chauffeurs.id = trajets.chauffeur_id
            WHERE trajets.id = :id'
        );
        $requete->execute(['id' => $id]);
        $trajet = $requete->fetch();

        return $trajet === false ? null : $trajet;
    }

    public function obtenirReferences(): array
    {
        return [
            'lignes' => $this->connexion->query(
                'SELECT
                    lignes.id,
                    gare_depart.nom AS nom_gare_depart,
                    gare_depart.ville AS ville_depart,
                    gare_arrivee.nom AS nom_gare_arrivee,
                    gare_arrivee.ville AS ville_arrivee
                FROM lignes
                INNER JOIN gares AS gare_depart ON gare_depart.id = lignes.gare_depart_id
                INNER JOIN gares AS gare_arrivee ON gare_arrivee.id = lignes.gare_arrivee_id
                ORDER BY gare_depart.ville COLLATE NOCASE,
                    gare_arrivee.ville COLLATE NOCASE,
                    lignes.id'
            )->fetchAll(),
            'vehicules' => $this->connexion->query(
                'SELECT id, immatriculation, capacite
                FROM vehicules
                ORDER BY immatriculation COLLATE NOCASE, id'
            )->fetchAll(),
            'chauffeurs' => $this->connexion->query(
                'SELECT id, nom
                FROM chauffeurs
                ORDER BY nom COLLATE NOCASE, id'
            )->fetchAll(),
        ];
    }

    public function creer(int $ligneId, int $vehiculeId, int $chauffeurId, string $dateDepart, string $statut): int
    {
        $requete = $this->connexion->prepare(
            'INSERT INTO trajets (ligne_id, vehicule_id, chauffeur_id, date_depart, statut)
            VALUES (:ligne_id, :vehicule_id, :chauffeur_id, :date_depart, :statut)'
        );
        $requete->execute([
            'ligne_id' => $ligneId,
            'vehicule_id' => $vehiculeId,
            'chauffeur_id' => $chauffeurId,
            'date_depart' => $dateDepart,
            'statut' => $statut,
        ]);

        return (int) $this->connexion->lastInsertId();
    }

    public function modifier(
        int $id,
        int $ligneId,
        int $vehiculeId,
        int $chauffeurId,
        string $dateDepart,
        string $statut
    ): void {
        $requete = $this->connexion->prepare(
            'UPDATE trajets
            SET ligne_id = :ligne_id,
                vehicule_id = :vehicule_id,
                chauffeur_id = :chauffeur_id,
                date_depart = :date_depart,
                statut = :statut
            WHERE id = :id'
        );
        $requete->execute([
            'id' => $id,
            'ligne_id' => $ligneId,
            'vehicule_id' => $vehiculeId,
            'chauffeur_id' => $chauffeurId,
            'date_depart' => $dateDepart,
            'statut' => $statut,
        ]);
    }

    public function supprimer(int $id): bool
    {
        $requete = $this->connexion->prepare(
            'DELETE FROM trajets
            WHERE id = :id
                AND NOT EXISTS (
                    SELECT 1 FROM commandes WHERE trajet_id = :id_commande
                )
                AND NOT EXISTS (
                    SELECT 1 FROM reservations WHERE trajet_id = :id_reservation
                )'
        );
        $requete->execute([
            'id' => $id,
            'id_commande' => $id,
            'id_reservation' => $id,
        ]);

        return $requete->rowCount() === 1;
    }

    private function construireConditionsListe(array $options): array
    {
        $conditions = [];
        $parametres = [];
        $recherche = $options['recherche'] ?? '';

        if (is_string($recherche) && $recherche !== '') {
            $motif = OptionsListe::motifRecherche($recherche);
            $champs = [
                'gare_depart.nom',
                'gare_depart.ville',
                'gare_arrivee.nom',
                'gare_arrivee.ville',
                'vehicules.immatriculation',
            ];
            $expressions = [];
            foreach ($champs as $index => $champ) {
                $nom = ':recherche_' . $index;
                $expressions[] = $champ . ' LIKE ' . $nom . " ESCAPE '!'";
                $parametres[$nom] = $motif;
            }
            $conditions[] = '(' . implode(' OR ', $expressions) . ')';
        }

        $filtre = $options['filtre'] ?? '';
        if (in_array($filtre, ['planifie', 'en_cours', 'termine', 'annule'], true)) {
            $conditions[] = 'trajets.statut = :statut';
            $parametres[':statut'] = $filtre;
        }
        if ($filtre === 'places_faibles') {
            $conditions[] = '(
                vehicules.capacite - (
                    SELECT COUNT(*)
                    FROM reservations
                    WHERE reservations.trajet_id = trajets.id
                        AND reservations.statut <> \'annulee\'
                )
            ) <= 5';
            $conditions[] = 'trajets.statut = \'planifie\'';
        }

        return [$conditions === [] ? '1 = 1' : implode(' AND ', $conditions), $parametres];
    }
}

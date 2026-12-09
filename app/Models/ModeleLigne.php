<?php

namespace App\Models;

use App\Database\Database;
use PDO;

class ModeleLigne
{
    private PDO $connexion;

    public function __construct()
    {
        $this->connexion = Database::getConnection();
    }

    public function obtenirTous(): array
    {
        $requete = $this->connexion->query(
            'SELECT
                lignes.id,
                gare_depart.nom AS nom_gare_depart,
                gare_depart.ville AS ville_depart,
                gare_arrivee.nom AS nom_gare_arrivee,
                gare_arrivee.ville AS ville_arrivee,
                EXISTS (
                    SELECT 1 FROM trajets WHERE trajets.ligne_id = lignes.id
                ) AS utilisee_par_trajet
            FROM lignes
            INNER JOIN gares AS gare_depart ON gare_depart.id = lignes.gare_depart_id
            INNER JOIN gares AS gare_arrivee ON gare_arrivee.id = lignes.gare_arrivee_id
            ORDER BY gare_depart.ville COLLATE NOCASE,
                gare_arrivee.ville COLLATE NOCASE,
                lignes.id'
        );

        return $requete->fetchAll();
    }

    public function obtenirParId(int $id): ?array
    {
        $requete = $this->connexion->prepare(
            'SELECT
                lignes.id,
                lignes.gare_depart_id,
                lignes.gare_arrivee_id,
                gare_depart.nom AS nom_gare_depart,
                gare_depart.ville AS ville_depart,
                gare_arrivee.nom AS nom_gare_arrivee,
                gare_arrivee.ville AS ville_arrivee,
                EXISTS (
                    SELECT 1 FROM trajets WHERE trajets.ligne_id = lignes.id
                ) AS utilisee_par_trajet
            FROM lignes
            INNER JOIN gares AS gare_depart ON gare_depart.id = lignes.gare_depart_id
            INNER JOIN gares AS gare_arrivee ON gare_arrivee.id = lignes.gare_arrivee_id
            WHERE lignes.id = :id'
        );
        $requete->execute(['id' => $id]);
        $ligne = $requete->fetch();

        return $ligne === false ? null : $ligne;
    }

    public function creer(
        string $nomGareDepart,
        string $villeDepart,
        string $nomGareArrivee,
        string $villeArrivee
    ): ?int {
        $this->connexion->beginTransaction();
        try {
            $gareDepartId = $this->obtenirOuCreerGare($nomGareDepart, $villeDepart);
            $gareArriveeId = $this->obtenirOuCreerGare($nomGareArrivee, $villeArrivee);

            if ($gareDepartId === $gareArriveeId || $this->ligneExiste($gareDepartId, $gareArriveeId)) {
                return null;
            }

            $requete = $this->connexion->prepare(
                'INSERT INTO lignes (gare_depart_id, gare_arrivee_id)
                VALUES (:gare_depart_id, :gare_arrivee_id)'
            );
            $requete->execute([
                'gare_depart_id' => $gareDepartId,
                'gare_arrivee_id' => $gareArriveeId,
            ]);
            $id = (int) $this->connexion->lastInsertId();
            $this->connexion->commit();

            return $id;
        } finally {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
        }
    }

    public function modifier(
        int $id,
        string $nomGareDepart,
        string $villeDepart,
        string $nomGareArrivee,
        string $villeArrivee
    ): bool {
        $this->connexion->beginTransaction();
        try {
            if ($this->estUtiliseeParTrajets($id)) {
                return false;
            }

            $gareDepartId = $this->obtenirOuCreerGare($nomGareDepart, $villeDepart);
            $gareArriveeId = $this->obtenirOuCreerGare($nomGareArrivee, $villeArrivee);

            if ($gareDepartId === $gareArriveeId
                || $this->ligneExiste($gareDepartId, $gareArriveeId, $id)
            ) {
                return false;
            }

            $requete = $this->connexion->prepare(
                'UPDATE lignes
                SET gare_depart_id = :gare_depart_id,
                    gare_arrivee_id = :gare_arrivee_id
                WHERE id = :id'
            );
            $requete->execute([
                'id' => $id,
                'gare_depart_id' => $gareDepartId,
                'gare_arrivee_id' => $gareArriveeId,
            ]);
            $modifie = $requete->rowCount() === 1;
            $this->connexion->commit();

            return $modifie;
        } finally {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
        }
    }

    public function supprimer(int $id): bool
    {
        $requete = $this->connexion->prepare(
            'DELETE FROM lignes
            WHERE id = :id
                AND NOT EXISTS (
                    SELECT 1 FROM trajets WHERE ligne_id = :id_trajet
                )'
        );
        $requete->execute([
            'id' => $id,
            'id_trajet' => $id,
        ]);

        return $requete->rowCount() === 1;
    }

    public function estUtiliseeParTrajets(int $id): bool
    {
        $requete = $this->connexion->prepare(
            'SELECT 1 FROM trajets WHERE ligne_id = :id LIMIT 1'
        );
        $requete->execute(['id' => $id]);

        return $requete->fetchColumn() !== false;
    }

    private function obtenirOuCreerGare(string $nom, string $ville): int
    {
        $insertion = $this->connexion->prepare(
            'INSERT OR IGNORE INTO gares (nom, ville)
            VALUES (:nom, :ville)'
        );
        $insertion->execute([
            'nom' => $nom,
            'ville' => $ville,
        ]);

        $requete = $this->connexion->prepare(
            'SELECT id FROM gares WHERE nom = :nom AND ville = :ville'
        );
        $requete->execute([
            'nom' => $nom,
            'ville' => $ville,
        ]);

        return (int) $requete->fetchColumn();
    }

    private function ligneExiste(int $gareDepartId, int $gareArriveeId, ?int $idExclu = null): bool
    {
        $requete = $this->connexion->prepare(
            'SELECT 1
            FROM lignes
            WHERE gare_depart_id = :gare_depart_id
                AND gare_arrivee_id = :gare_arrivee_id
                AND (:id_exclu IS NULL OR id <> :id_exclu)
            LIMIT 1'
        );
        $requete->execute([
            'gare_depart_id' => $gareDepartId,
            'gare_arrivee_id' => $gareArriveeId,
            'id_exclu' => $idExclu,
        ]);

        return $requete->fetchColumn() !== false;
    }
}

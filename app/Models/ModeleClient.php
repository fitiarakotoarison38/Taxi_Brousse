<?php

namespace App\Models;

use App\Database\Database;
use PDO;

class ModeleClient
{
    private PDO $connexion;

    public function __construct()
    {
        $this->connexion = Database::getConnection();
    }

    public function obtenirTous(): array
    {
        $requete = $this->connexion->query(
            'SELECT id, nom, telephone
            FROM passagers
            ORDER BY nom COLLATE NOCASE, id'
        );

        return $requete->fetchAll();
    }

    public function obtenirParId(int $id): ?array
    {
        $requete = $this->connexion->prepare(
            'SELECT id, nom, telephone
            FROM passagers
            WHERE id = :id'
        );
        $requete->execute(['id' => $id]);
        $client = $requete->fetch();

        return $client === false ? null : $client;
    }

    public function creer(string $nom, ?string $telephone): int
    {
        $requete = $this->connexion->prepare(
            'INSERT INTO passagers (nom, telephone)
            VALUES (:nom, :telephone)'
        );
        $requete->execute([
            'nom' => $nom,
            'telephone' => $telephone,
        ]);

        return (int) $this->connexion->lastInsertId();
    }

    public function modifier(int $id, string $nom, ?string $telephone): void
    {
        $requete = $this->connexion->prepare(
            'UPDATE passagers
            SET nom = :nom, telephone = :telephone
            WHERE id = :id'
        );
        $requete->execute([
            'id' => $id,
            'nom' => $nom,
            'telephone' => $telephone,
        ]);
    }

    public function supprimer(int $id): bool
    {
        $requete = $this->connexion->prepare(
            'DELETE FROM passagers
            WHERE id = :id
                AND NOT EXISTS (
                    SELECT 1
                    FROM reservations
                    WHERE passager_id = :id_reservation
                )'
        );
        $requete->execute([
            'id' => $id,
            'id_reservation' => $id,
        ]);

        return $requete->rowCount() === 1;
    }
}

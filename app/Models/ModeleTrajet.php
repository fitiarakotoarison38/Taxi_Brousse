<?php

namespace App\Models;

use App\Database\Database;
use PDO;

class ModeleTrajet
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
                trajets.id,
                trajets.date_depart,
                trajets.statut,
                gare_depart.nom AS nom_gare_depart,
                gare_depart.ville AS ville_depart,
                gare_arrivee.nom AS nom_gare_arrivee,
                gare_arrivee.ville AS ville_arrivee
            FROM trajets
            INNER JOIN lignes ON lignes.id = trajets.ligne_id
            INNER JOIN gares AS gare_depart ON gare_depart.id = lignes.gare_depart_id
            INNER JOIN gares AS gare_arrivee ON gare_arrivee.id = lignes.gare_arrivee_id
            ORDER BY trajets.date_depart, trajets.id'
        );

        return $requete->fetchAll();
    }

    public function obtenirParId(int $id): ?array
    {
        $requete = $this->connexion->prepare(
            'SELECT
                trajets.id,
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
}

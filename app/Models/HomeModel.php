<?php

namespace App\Models;

use App\Database\Database;
use PDO;

class HomeModel
{
    private PDO $connexion;

    public function __construct()
    {
        $this->connexion = Database::getConnection();
    }

    public function obtenirIndicateurs(): array
    {
        $maintenant = date('Y-m-d H:i:s');
        $requete = $this->connexion->prepare(
            'SELECT
                (
                    SELECT COUNT(*)
                    FROM trajets
                    WHERE statut = \'planifie\' AND date_depart >= :date_trajets
                ) AS trajets_a_venir,
                (
                    SELECT COALESCE(SUM(vehicules.capacite), 0)
                    FROM trajets
                    INNER JOIN vehicules ON vehicules.id = trajets.vehicule_id
                    WHERE trajets.statut = \'planifie\' AND trajets.date_depart >= :date_capacite
                ) AS capacite_totale,
                (
                    SELECT COUNT(*)
                    FROM reservations
                    INNER JOIN trajets ON trajets.id = reservations.trajet_id
                    WHERE trajets.statut = \'planifie\'
                        AND trajets.date_depart >= :date_places
                        AND reservations.statut <> \'annulee\'
                ) AS places_reservees,
                (
                    SELECT COUNT(*)
                    FROM commandes
                    WHERE statut = \'en_attente\' AND supprimee_le IS NULL
                ) AS commandes_en_attente,
                (
                    SELECT COUNT(*)
                    FROM commandes
                    WHERE statut = \'confirmee\' AND supprimee_le IS NULL
                ) AS commandes_confirmees,
                (
                    SELECT COUNT(*)
                    FROM commandes
                    WHERE statut = \'annulee\' AND supprimee_le IS NULL
                ) AS commandes_annulees'
        );
        $requete->execute([
            'date_trajets' => $maintenant,
            'date_capacite' => $maintenant,
            'date_places' => $maintenant,
        ]);
        $indicateurs = $requete->fetch();
        $capacite = (int) $indicateurs['capacite_totale'];
        $placesReservees = (int) $indicateurs['places_reservees'];

        return [
            'trajets_a_venir' => (int) $indicateurs['trajets_a_venir'],
            'capacite_totale' => $capacite,
            'places_reservees' => $placesReservees,
            'taux_occupation' => $capacite > 0
                ? (int) round($placesReservees * 100 / $capacite)
                : 0,
            'commandes_en_attente' => (int) $indicateurs['commandes_en_attente'],
            'commandes_confirmees' => (int) $indicateurs['commandes_confirmees'],
            'commandes_annulees' => (int) $indicateurs['commandes_annulees'],
        ];
    }

    public function obtenirProchainsDeparts(int $limite = 5): array
    {
        $requete = $this->connexion->prepare(
            'SELECT
                trajets.id,
                trajets.date_depart,
                gare_depart.ville AS ville_depart,
                gare_arrivee.ville AS ville_arrivee,
                vehicules.immatriculation,
                vehicules.capacite,
                COALESCE(reservations_actives.nombre_places, 0) AS nombre_places
            FROM trajets
            INNER JOIN lignes ON lignes.id = trajets.ligne_id
            INNER JOIN gares AS gare_depart ON gare_depart.id = lignes.gare_depart_id
            INNER JOIN gares AS gare_arrivee ON gare_arrivee.id = lignes.gare_arrivee_id
            INNER JOIN vehicules ON vehicules.id = trajets.vehicule_id
            LEFT JOIN (
                SELECT trajet_id, COUNT(*) AS nombre_places
                FROM reservations
                WHERE statut <> \'annulee\'
                GROUP BY trajet_id
            ) AS reservations_actives ON reservations_actives.trajet_id = trajets.id
            WHERE trajets.statut = \'planifie\' AND trajets.date_depart >= :maintenant
            ORDER BY trajets.date_depart, trajets.id
            LIMIT :limite'
        );
        $requete->bindValue(':maintenant', date('Y-m-d H:i:s'));
        $requete->bindValue(':limite', max(1, $limite), PDO::PARAM_INT);
        $requete->execute();

        return $requete->fetchAll();
    }

    public function obtenirAlertes(int $seuilPlacesFaibles = 5): array
    {
        $maintenant = date('Y-m-d H:i:s');

        $placesFaibles = $this->connexion->prepare(
            'SELECT trajets.id,
                trajets.date_depart,
                vehicules.immatriculation,
                vehicules.capacite,
                COUNT(reservations.id) AS places_reservees,
                (vehicules.capacite - COUNT(reservations.id)) AS places_restantes
            FROM trajets
            INNER JOIN vehicules ON vehicules.id = trajets.vehicule_id
            LEFT JOIN reservations ON reservations.trajet_id = trajets.id
                AND reservations.statut <> \'annulee\'
            WHERE trajets.statut = \'planifie\'
                AND trajets.date_depart >= :maintenant
            GROUP BY trajets.id, trajets.date_depart, vehicules.immatriculation,
                vehicules.capacite
            HAVING (vehicules.capacite - COUNT(reservations.id)) <= :seuil
            ORDER BY places_restantes, trajets.date_depart, trajets.id'
        );
        $placesFaibles->bindValue(':maintenant', $maintenant);
        $placesFaibles->bindValue(':seuil', $seuilPlacesFaibles, PDO::PARAM_INT);
        $placesFaibles->execute();

        $commandesEnRetard = $this->connexion->prepare(
            'SELECT COUNT(*) AS nombre
            FROM commandes
            INNER JOIN trajets ON trajets.id = commandes.trajet_id
            WHERE commandes.statut = \'en_attente\'
                AND commandes.supprimee_le IS NULL
                AND trajets.date_depart < :maintenant'
        );
        $commandesEnRetard->execute(['maintenant' => $maintenant]);
        $nombreRetard = (int) $commandesEnRetard->fetchColumn();

        return [
            'places_faibles' => $placesFaibles->fetchAll(),
            'seuil_places_faibles' => $seuilPlacesFaibles,
            'commandes_en_retard' => $nombreRetard,
        ];
    }
}

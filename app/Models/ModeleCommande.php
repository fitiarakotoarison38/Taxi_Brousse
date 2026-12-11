<?php

namespace App\Models;

use App\Database\Database;
use App\Support\OptionsListe;
use DomainException;
use PDO;

class ModeleCommande
{
    private PDO $connexion;

    public function __construct()
    {
        $this->connexion = Database::getConnection();
    }

    public function obtenirTous(
        array $options = [],
        int $limite = 10,
        int $decalage = 0,
        bool $corbeille = false
    ): array
    {
        [$conditions, $parametres] = $this->construireConditionsListe($options);
        $conditions .= $corbeille
            ? ' AND commandes.supprimee_le IS NOT NULL'
            : ' AND commandes.supprimee_le IS NULL';
        $ordreAutorise = [
            'date' => $corbeille ? 'commandes.supprimee_le' : 'commandes.date_commande',
            'depart' => 'trajets.date_depart',
            'acheteur' => 'acheteur.nom COLLATE NOCASE',
            'statut' => $corbeille
                ? 'commandes.statut_avant_corbeille COLLATE NOCASE'
                : 'commandes.statut COLLATE NOCASE',
            'places' => 'nombre_places',
        ];
        $ordre = $ordreAutorise[$options['tri'] ?? 'date'] ?? $ordreAutorise['date'];
        $sens = ($options['sens'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';
        $requete = $this->connexion->prepare(
            'SELECT
                commandes.id,
                commandes.statut,
                commandes.date_commande,
                commandes.supprimee_le,
                commandes.statut_avant_corbeille,
                acheteur.nom AS nom_acheteur,
                trajets.date_depart,
                gare_depart.ville AS ville_depart,
                gare_arrivee.ville AS ville_arrivee,
                SUM(CASE
                    WHEN reservations.id IS NOT NULL AND reservations.statut <> \'annulee\' THEN 1
                    ELSE 0
                END) AS nombre_places
            FROM commandes
            INNER JOIN passagers AS acheteur ON acheteur.id = commandes.acheteur_id
            INNER JOIN trajets ON trajets.id = commandes.trajet_id
            INNER JOIN lignes ON lignes.id = trajets.ligne_id
            INNER JOIN gares AS gare_depart ON gare_depart.id = lignes.gare_depart_id
            INNER JOIN gares AS gare_arrivee ON gare_arrivee.id = lignes.gare_arrivee_id
            LEFT JOIN reservations ON reservations.commande_id = commandes.id
            WHERE ' . $conditions . '
            GROUP BY commandes.id
            ORDER BY ' . $ordre . ' ' . $sens . ',
                commandes.id ' . $sens . '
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

    public function compterTous(array $options = [], bool $corbeille = false): int
    {
        [$conditions, $parametres] = $this->construireConditionsListe($options);
        $conditions .= $corbeille
            ? ' AND commandes.supprimee_le IS NOT NULL'
            : ' AND commandes.supprimee_le IS NULL';
        $requete = $this->connexion->prepare(
            'SELECT COUNT(*)
            FROM commandes
            INNER JOIN passagers AS acheteur ON acheteur.id = commandes.acheteur_id
            INNER JOIN trajets ON trajets.id = commandes.trajet_id
            INNER JOIN lignes ON lignes.id = trajets.ligne_id
            INNER JOIN gares AS gare_depart ON gare_depart.id = lignes.gare_depart_id
            INNER JOIN gares AS gare_arrivee ON gare_arrivee.id = lignes.gare_arrivee_id
            WHERE ' . $conditions
        );
        $requete->execute($parametres);

        return (int) $requete->fetchColumn();
    }

    public function obtenirParId(int $id): ?array
    {
        $requete = $this->connexion->prepare(
            'SELECT
                commandes.id,
                commandes.acheteur_id,
                commandes.trajet_id,
                commandes.statut,
                commandes.date_commande,
                commandes.supprimee_le,
                commandes.statut_avant_corbeille,
                acheteur.nom AS nom_acheteur,
                trajets.date_depart,
                trajets.statut AS statut_trajet,
                vehicules.capacite,
                gare_depart.nom AS nom_gare_depart,
                gare_depart.ville AS ville_depart,
                gare_arrivee.nom AS nom_gare_arrivee,
                gare_arrivee.ville AS ville_arrivee
            FROM commandes
            INNER JOIN passagers AS acheteur ON acheteur.id = commandes.acheteur_id
            INNER JOIN trajets ON trajets.id = commandes.trajet_id
            INNER JOIN vehicules ON vehicules.id = trajets.vehicule_id
            INNER JOIN lignes ON lignes.id = trajets.ligne_id
            INNER JOIN gares AS gare_depart ON gare_depart.id = lignes.gare_depart_id
            INNER JOIN gares AS gare_arrivee ON gare_arrivee.id = lignes.gare_arrivee_id
            WHERE commandes.id = :id'
        );
        $requete->execute(['id' => $id]);
        $commande = $requete->fetch();

        return $commande === false ? null : $commande;
    }

    public function obtenirPlaces(int $commandeId): array
    {
        $requete = $this->connexion->prepare(
            'SELECT
                reservations.id,
                reservations.passager_id,
                reservations.numero_place,
                reservations.statut,
                passagers.nom AS nom_passager
            FROM reservations
            INNER JOIN passagers ON passagers.id = reservations.passager_id
            WHERE reservations.commande_id = :commande_id
            ORDER BY reservations.numero_place, reservations.id'
        );
        $requete->execute(['commande_id' => $commandeId]);

        return $requete->fetchAll();
    }

    public function obtenirHistoriqueStatuts(int $commandeId): array
    {
        $requete = $this->connexion->prepare(
            'SELECT command_status_history.ancien_statut,
                command_status_history.nouveau_statut,
                command_status_history.changed_at,
                users.nom AS utilisateur
            FROM command_status_history
            LEFT JOIN users ON users.id = command_status_history.user_id
            WHERE command_status_history.commande_id = :commande_id
            ORDER BY command_status_history.changed_at, command_status_history.id'
        );
        $requete->execute(['commande_id' => $commandeId]);

        return $requete->fetchAll();
    }

    public function obtenirReferences(): array
    {
        return [
            'passagers' => $this->connexion->query(
                'SELECT id, nom
                FROM passagers
                ORDER BY nom COLLATE NOCASE, id'
            )->fetchAll(),
            'trajets' => $this->connexion->query(
                'SELECT
                    trajets.id,
                    trajets.date_depart,
                    vehicules.capacite,
                    gare_depart.ville AS ville_depart,
                    gare_arrivee.ville AS ville_arrivee
                FROM trajets
                INNER JOIN vehicules ON vehicules.id = trajets.vehicule_id
                INNER JOIN lignes ON lignes.id = trajets.ligne_id
                INNER JOIN gares AS gare_depart ON gare_depart.id = lignes.gare_depart_id
                INNER JOIN gares AS gare_arrivee ON gare_arrivee.id = lignes.gare_arrivee_id
                WHERE trajets.statut = \'planifie\'
                ORDER BY trajets.date_depart, trajets.id'
            )->fetchAll(),
        ];
    }

    public function creer(int $acheteurId, int $trajetId, array $places, int $userId, ?string $idempotencyKey = null): int
    {
        $this->connexion->beginTransaction();
        try {
            if ($idempotencyKey !== null && $idempotencyKey !== '') {
                if (!preg_match('/\A[a-f0-9]{8}-(?:[a-f0-9]{4}-){3}[a-f0-9]{12}\z/i', $idempotencyKey)) {
                    throw new DomainException('La clé de soumission est invalide. Rechargez le formulaire.');
                }
                $requestHash = hash('sha256', json_encode(
                    [$acheteurId, $trajetId, $places],
                    JSON_THROW_ON_ERROR
                ));
                $existing = $this->connexion->prepare(
                    'SELECT entity_id, request_hash FROM form_idempotency
                    WHERE idempotency_key = :idempotency_key
                        AND entity_type = \'commande\'
                        AND user_id = :user_id'
                );
                $existing->execute([
                    'idempotency_key' => $idempotencyKey,
                    'user_id' => $userId,
                ]);
                $existingRow = $existing->fetch();
                if ($existingRow !== false) {
                    if (!hash_equals($existingRow['request_hash'], $requestHash)) {
                        throw new DomainException('Cette clé de soumission a déjà été utilisée avec des données différentes.');
                    }
                    $this->connexion->commit();
                    return (int) $existingRow['entity_id'];
                }
            }

            $trajet = $this->obtenirTrajetCommandable($trajetId);
            $this->validerAcheteur($acheteurId);
            $this->validerPlaces($trajetId, (int) $trajet['capacite'], $places);

            $requete = $this->connexion->prepare(
                'INSERT INTO commandes (acheteur_id, trajet_id, statut)
                VALUES (:acheteur_id, :trajet_id, \'en_attente\')'
            );
            $requete->execute([
                'acheteur_id' => $acheteurId,
                'trajet_id' => $trajetId,
            ]);
            $commandeId = (int) $this->connexion->lastInsertId();

            $this->insererPlaces($commandeId, $trajetId, $places, 'en_attente');
            $this->enregistrerChangementStatut($commandeId, null, 'en_attente', $userId);
            if ($idempotencyKey !== null && $idempotencyKey !== '') {
                $statement = $this->connexion->prepare(
                    'INSERT INTO form_idempotency
                        (idempotency_key, entity_type, entity_id, user_id, request_hash)
                    VALUES (:idempotency_key, \'commande\', :entity_id, :user_id, :request_hash)'
                );
                $statement->execute([
                    'idempotency_key' => $idempotencyKey,
                    'entity_id' => $commandeId,
                    'user_id' => $userId,
                    'request_hash' => $requestHash,
                ]);
            }
            $this->connexion->commit();

            return $commandeId;
        } finally {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
        }
    }

    public function modifier(int $id, int $acheteurId, array $places): void
    {
        $this->connexion->beginTransaction();
        try {
            $commande = $this->obtenirCommandeModifiable($id);
            $trajet = $this->obtenirTrajetCommandable((int) $commande['trajet_id']);
            $this->verifierAbsencePaiement($id);
            $this->validerAcheteur($acheteurId);
            $this->validerPlaces(
                (int) $commande['trajet_id'],
                (int) $trajet['capacite'],
                $places,
                $id
            );

            $requete = $this->connexion->prepare(
                'UPDATE commandes SET acheteur_id = :acheteur_id WHERE id = :id'
            );
            $requete->execute([
                'id' => $id,
                'acheteur_id' => $acheteurId,
            ]);

            $placesExistantes = $this->obtenirPlacesActives($id);
            $placesDemandees = [];
            foreach ($places as $place) {
                $placesDemandees[$place['numero_place']] = $place['passager_id'];
            }

            foreach ($placesExistantes as $placeExistante) {
                $numeroPlace = (int) $placeExistante['numero_place'];
                if (!array_key_exists($numeroPlace, $placesDemandees)) {
                    $this->changerStatutReservation((int) $placeExistante['id'], 'annulee');
                } elseif ((int) $placeExistante['passager_id'] !== $placesDemandees[$numeroPlace]) {
                    $this->changerPassagerReservation(
                        (int) $placeExistante['id'],
                        $placesDemandees[$numeroPlace]
                    );
                }
            }

            $placesExistantesParNumero = [];
            foreach ($placesExistantes as $placeExistante) {
                $placesExistantesParNumero[(int) $placeExistante['numero_place']] = true;
            }
            $nouvellesPlaces = array_values(array_filter(
                $places,
                static function (array $place) use ($placesExistantesParNumero): bool {
                    return !isset($placesExistantesParNumero[$place['numero_place']]);
                }
            ));

            $this->insererPlaces(
                $id,
                (int) $commande['trajet_id'],
                $nouvellesPlaces,
                $commande['statut']
            );
            $this->connexion->commit();
        } finally {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
        }
    }

    public function confirmer(int $id, int $userId): void
    {
        $this->connexion->beginTransaction();
        try {
            $requete = $this->connexion->prepare(
                'SELECT statut FROM commandes WHERE id = :id AND supprimee_le IS NULL'
            );
            $requete->execute(['id' => $id]);
            $commande = $requete->fetch();
            if ($commande === false) {
                throw new DomainException('La commande demandée n’existe pas ou se trouve dans la corbeille.');
            }
            if ($commande['statut'] !== 'en_attente') {
                throw new DomainException('Seule une commande en attente peut être confirmée.');
            }

            $requete = $this->connexion->prepare(
                'UPDATE reservations SET statut = \'confirmee\'
                WHERE commande_id = :commande_id AND statut = \'en_attente\''
            );
            $requete->execute(['commande_id' => $id]);
            $requete = $this->connexion->prepare(
                'UPDATE commandes SET statut = \'confirmee\' WHERE id = :id'
            );
            $requete->execute(['id' => $id]);
            $this->enregistrerChangementStatut($id, 'en_attente', 'confirmee', $userId);
            $this->connexion->commit();
        } finally {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
        }
    }

    public function annuler(int $id, int $userId): void
    {
        $this->connexion->beginTransaction();
        try {
            $requete = $this->connexion->prepare(
                'SELECT id, statut FROM commandes WHERE id = :id'
            );
            $requete->execute(['id' => $id]);
            $commande = $requete->fetch();
            if ($commande === false) {
                throw new DomainException('La commande demandée n’existe pas.');
            }
            if ($commande['statut'] === 'annulee') {
                throw new DomainException('Cette commande est déjà annulée.');
            }
            $this->verifierAbsencePaiement($id);

            $requete = $this->connexion->prepare(
                'UPDATE reservations
                SET statut = \'annulee\'
                WHERE commande_id = :commande_id AND statut <> \'annulee\''
            );
            $requete->execute(['commande_id' => $id]);

            $requete = $this->connexion->prepare(
                'UPDATE commandes SET statut = \'annulee\' WHERE id = :id'
            );
            $requete->execute(['id' => $id]);
            $this->enregistrerChangementStatut($id, $commande['statut'], 'annulee', $userId);
            $this->connexion->commit();
        } finally {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
        }
    }

    public function mettreEnCorbeille(int $id, int $userId): void
    {
        $this->connexion->beginTransaction();
        try {
            $requete = $this->connexion->prepare(
                'SELECT statut, supprimee_le FROM commandes WHERE id = :id'
            );
            $requete->execute(['id' => $id]);
            $commande = $requete->fetch();
            if ($commande === false) {
                throw new DomainException('La commande demandée n’existe pas.');
            }
            if ($commande['supprimee_le'] !== null) {
                throw new DomainException('Cette commande se trouve déjà dans la corbeille.');
            }
            $this->verifierAbsencePaiement($id);

            $requete = $this->connexion->prepare(
                'UPDATE reservations
                SET statut_avant_corbeille = statut,
                    statut = \'annulee\'
                WHERE commande_id = :commande_id'
            );
            $requete->execute(['commande_id' => $id]);

            $requete = $this->connexion->prepare(
                'UPDATE commandes
                SET statut_avant_corbeille = statut,
                    statut = \'annulee\',
                    supprimee_le = CURRENT_TIMESTAMP
                WHERE id = :id'
            );
            $requete->execute(['id' => $id]);
            AuditLogModel::enregistrer($userId, 'commande.trashed', 'commande', $id);
            if ($commande['statut'] !== 'annulee') {
                $this->enregistrerChangementStatut(
                    $id,
                    $commande['statut'],
                    'annulee',
                    $userId
                );
            }
            $this->connexion->commit();
        } finally {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
        }
    }

    public function restaurer(int $id, int $userId): void
    {
        $this->connexion->beginTransaction();
        try {
            $requete = $this->connexion->prepare(
                'SELECT trajet_id, statut_avant_corbeille
                FROM commandes
                WHERE id = :id AND supprimee_le IS NOT NULL'
            );
            $requete->execute(['id' => $id]);
            $commande = $requete->fetch();
            if ($commande === false) {
                throw new DomainException('La commande demandée n’est pas dans la corbeille.');
            }
            if (!in_array($commande['statut_avant_corbeille'], ['en_attente', 'confirmee', 'annulee'], true)) {
                throw new DomainException('L’état d’origine de cette commande est invalide.');
            }
            $this->verifierAbsencePaiement($id);

            if ($commande['statut_avant_corbeille'] !== 'annulee') {
                $trajet = $this->obtenirTrajetCommandable((int) $commande['trajet_id']);
                $requete = $this->connexion->prepare(
                    'SELECT numero_place, passager_id
                    FROM reservations
                    WHERE commande_id = :commande_id
                        AND statut_avant_corbeille <> \'annulee\''
                );
                $requete->execute(['commande_id' => $id]);
                $places = $requete->fetchAll();
                if ($places === []) {
                    throw new DomainException('Aucune place active n’est disponible pour restaurer cette commande.');
                }
                $this->validerPlaces(
                    (int) $commande['trajet_id'],
                    (int) $trajet['capacite'],
                    $places,
                    $id
                );
            }

            $requete = $this->connexion->prepare(
                'UPDATE reservations
                SET statut = COALESCE(statut_avant_corbeille, \'annulee\'),
                    statut_avant_corbeille = NULL
                WHERE commande_id = :commande_id'
            );
            $requete->execute(['commande_id' => $id]);

            $requete = $this->connexion->prepare(
                'UPDATE commandes
                SET statut = statut_avant_corbeille,
                    statut_avant_corbeille = NULL,
                    supprimee_le = NULL
                WHERE id = :id'
            );
            $requete->execute(['id' => $id]);
            if ($commande['statut_avant_corbeille'] !== 'annulee') {
                $this->enregistrerChangementStatut(
                    $id,
                    'annulee',
                    $commande['statut_avant_corbeille'],
                    $userId
                );
            }
            AuditLogModel::enregistrer($userId, 'commande.restored', 'commande', $id);
            $this->connexion->commit();
        } finally {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
        }
    }

    public function supprimerDefinitivement(int $id, int $userId): void
    {
        $this->connexion->beginTransaction();
        try {
            $requete = $this->connexion->prepare(
                'SELECT id, supprimee_le FROM commandes WHERE id = :id'
            );
            $requete->execute(['id' => $id]);
            $commande = $requete->fetch();
            if ($commande === false) {
                throw new DomainException('La commande demandée n’existe pas.');
            }
            if ($commande['supprimee_le'] === null) {
                throw new DomainException('Seules les commandes de la corbeille peuvent être supprimées définitivement.');
            }
            $this->verifierAbsencePaiement($id);
            $paiements = $this->connexion->prepare(
                'SELECT 1
                FROM paiements
                INNER JOIN reservations ON reservations.id = paiements.reservation_id
                WHERE reservations.commande_id = :commande_id
                LIMIT 1'
            );
            $paiements->execute(['commande_id' => $id]);
            if ($paiements->fetchColumn() !== false) {
                throw new DomainException(
                    'Cette commande possède des paiements associés et ne peut pas être supprimée définitivement.'
                );
            }

            $this->connexion->prepare(
                'DELETE FROM command_status_history WHERE commande_id = :id'
            )->execute(['id' => $id]);
            $this->connexion->prepare(
                'DELETE FROM reservations WHERE commande_id = :id'
            )->execute(['id' => $id]);
            $this->connexion->prepare(
                'DELETE FROM commandes WHERE id = :id'
            )->execute(['id' => $id]);

            AuditLogModel::enregistrer(
                $userId,
                'commande.deleted_permanently',
                'commande',
                $id
            );
            $this->connexion->commit();
        } finally {
            if ($this->connexion->inTransaction()) {
                $this->connexion->rollBack();
            }
        }
    }

    private function obtenirTrajetCommandable(int $trajetId): array
    {
        $requete = $this->connexion->prepare(
            'SELECT trajets.id, trajets.statut, vehicules.capacite
            FROM trajets
            INNER JOIN vehicules ON vehicules.id = trajets.vehicule_id
            WHERE trajets.id = :id'
        );
        $requete->execute(['id' => $trajetId]);
        $trajet = $requete->fetch();

        if ($trajet === false || $trajet['statut'] !== 'planifie') {
            throw new DomainException('Le trajet sélectionné n’est pas disponible pour une commande.');
        }

        return $trajet;
    }

    private function obtenirCommandeModifiable(int $id): array
    {
        $requete = $this->connexion->prepare(
            'SELECT id, trajet_id, statut
            FROM commandes
            WHERE id = :id'
        );
        $requete->execute(['id' => $id]);
        $commande = $requete->fetch();

        if ($commande === false) {
            throw new DomainException('La commande demandée n’existe pas.');
        }
        if ($commande['statut'] === 'annulee') {
            throw new DomainException('Une commande annulée ne peut plus être modifiée.');
        }

        return $commande;
    }

    private function validerAcheteur(int $acheteurId): void
    {
        $requete = $this->connexion->prepare(
            'SELECT 1 FROM passagers WHERE id = :id'
        );
        $requete->execute(['id' => $acheteurId]);

        if ($requete->fetchColumn() === false) {
            throw new DomainException('L’acheteur sélectionné n’existe pas.');
        }
    }

    private function validerPlaces(
        int $trajetId,
        int $capacite,
        array $places,
        ?int $commandeId = null
    ): void {
        if ($places === []) {
            throw new DomainException('Ajoutez au moins une place à la commande.');
        }

        $numeros = [];
        $requetePassager = $this->connexion->prepare(
            'SELECT 1 FROM passagers WHERE id = :id'
        );
        $requetePlace = $this->connexion->prepare(
            'SELECT 1
            FROM reservations
            WHERE trajet_id = :trajet_id
                AND numero_place = :numero_place
                AND statut <> \'annulee\'
                AND (:commande_id_null_check IS NULL OR commande_id <> :commande_id_exclu)
            LIMIT 1'
        );

        foreach ($places as $place) {
            $numero = (int) $place['numero_place'];
            $passagerId = (int) $place['passager_id'];
            if ($numero < 1 || $numero > $capacite) {
                throw new DomainException('La place numéro ' . $numero . ' dépasse la capacité du véhicule.');
            }
            if (isset($numeros[$numero])) {
                throw new DomainException('La place numéro ' . $numero . ' apparaît plusieurs fois.');
            }
            $numeros[$numero] = true;

            $requetePassager->execute(['id' => $passagerId]);
            if ($requetePassager->fetchColumn() === false) {
                throw new DomainException('Un passager sélectionné n’existe pas.');
            }

            $requetePlace->execute([
                'trajet_id' => $trajetId,
                'numero_place' => $numero,
                'commande_id_null_check' => $commandeId,
                'commande_id_exclu' => $commandeId,
            ]);
            if ($requetePlace->fetchColumn() !== false) {
                throw new DomainException('La place numéro ' . $numero . ' est déjà réservée.');
            }
        }
    }

    private function insererPlaces(int $commandeId, int $trajetId, array $places, string $statut): void
    {
        $requete = $this->connexion->prepare(
            'INSERT INTO reservations
                (commande_id, trajet_id, passager_id, numero_place, statut)
            VALUES
                (:commande_id, :trajet_id, :passager_id, :numero_place, :statut)'
        );

        foreach ($places as $place) {
            $requete->execute([
                'commande_id' => $commandeId,
                'trajet_id' => $trajetId,
                'passager_id' => $place['passager_id'],
                'numero_place' => $place['numero_place'],
                'statut' => $statut,
            ]);
        }
    }

    private function enregistrerChangementStatut(
        int $commandeId,
        ?string $ancienStatut,
        string $nouveauStatut,
        int $userId
    ): void {
        $requete = $this->connexion->prepare(
            'INSERT INTO command_status_history
                (commande_id, ancien_statut, nouveau_statut, user_id)
            VALUES (:commande_id, :ancien_statut, :nouveau_statut, :user_id)'
        );
        $requete->execute([
            'commande_id' => $commandeId,
            'ancien_statut' => $ancienStatut,
            'nouveau_statut' => $nouveauStatut,
            'user_id' => $userId,
        ]);
        AuditLogModel::enregistrer(
            $userId,
            'command.status_changed',
            'commande',
            $commandeId,
            ['from' => $ancienStatut, 'to' => $nouveauStatut]
        );
    }

    private function obtenirPlacesActives(int $commandeId): array
    {
        $requete = $this->connexion->prepare(
            'SELECT id, passager_id, numero_place
            FROM reservations
            WHERE commande_id = :commande_id AND statut <> \'annulee\''
        );
        $requete->execute(['commande_id' => $commandeId]);

        return $requete->fetchAll();
    }

    private function changerStatutReservation(int $id, string $statut): void
    {
        $requete = $this->connexion->prepare(
            'UPDATE reservations SET statut = :statut WHERE id = :id'
        );
        $requete->execute([
            'id' => $id,
            'statut' => $statut,
        ]);
    }

    private function changerPassagerReservation(int $id, int $passagerId): void
    {
        $requete = $this->connexion->prepare(
            'UPDATE reservations SET passager_id = :passager_id WHERE id = :id'
        );
        $requete->execute([
            'id' => $id,
            'passager_id' => $passagerId,
        ]);
    }

    private function verifierAbsencePaiement(int $commandeId): void
    {
        $requete = $this->connexion->prepare(
            'SELECT 1
            FROM paiements
            INNER JOIN reservations ON reservations.id = paiements.reservation_id
            WHERE reservations.commande_id = :commande_id
                AND paiements.statut = \'paye\'
            LIMIT 1'
        );
        $requete->execute(['commande_id' => $commandeId]);

        if ($requete->fetchColumn() !== false) {
            throw new DomainException(
                'Cette commande contient un paiement effectué et ne peut pas être modifiée ou annulée.'
            );
        }
    }

    private function construireConditionsListe(array $options): array
    {
        $conditions = [];
        $parametres = [];
        $recherche = $options['recherche'] ?? '';

        if (is_string($recherche) && $recherche !== '') {
            $motif = OptionsListe::motifRecherche($recherche);
            $champs = [
                'acheteur.nom',
                'gare_depart.nom',
                'gare_depart.ville',
                'gare_arrivee.nom',
                'gare_arrivee.ville',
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
        if (in_array($filtre, ['en_attente', 'confirmee', 'annulee'], true)) {
            $conditions[] = 'commandes.statut = :statut';
            $parametres[':statut'] = $filtre;
        }
        if ($filtre === 'retard') {
            $conditions[] = 'commandes.statut = \'en_attente\'';
            $conditions[] = 'commandes.supprimee_le IS NULL';
            $conditions[] = 'trajets.date_depart < :maintenant_retard';
            $parametres[':maintenant_retard'] = date('Y-m-d H:i:s');
        }

        return [$conditions === [] ? '1 = 1' : implode(' AND ', $conditions), $parametres];
    }
}

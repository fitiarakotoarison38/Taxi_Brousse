CREATE TABLE IF NOT EXISTS gares (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    ville TEXT NOT NULL,
    UNIQUE (nom, ville)
);

CREATE TABLE IF NOT EXISTS lignes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    gare_depart_id INTEGER NOT NULL REFERENCES gares(id) ON DELETE RESTRICT,
    gare_arrivee_id INTEGER NOT NULL REFERENCES gares(id) ON DELETE RESTRICT,
    CHECK (gare_depart_id <> gare_arrivee_id),
    UNIQUE (gare_depart_id, gare_arrivee_id)
);

CREATE TABLE IF NOT EXISTS vehicules (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    immatriculation TEXT NOT NULL UNIQUE,
    capacite INTEGER NOT NULL CHECK (capacite > 0)
);

CREATE TABLE IF NOT EXISTS chauffeurs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    telephone TEXT
);

CREATE TABLE IF NOT EXISTS trajets (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ligne_id INTEGER NOT NULL REFERENCES lignes(id) ON DELETE RESTRICT,
    vehicule_id INTEGER NOT NULL REFERENCES vehicules(id) ON DELETE RESTRICT,
    chauffeur_id INTEGER NOT NULL REFERENCES chauffeurs(id) ON DELETE RESTRICT,
    date_depart TEXT NOT NULL,
    statut TEXT NOT NULL DEFAULT 'planifie'
        CHECK (statut IN ('planifie', 'en_cours', 'termine', 'annule'))
);

CREATE TABLE IF NOT EXISTS passagers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    telephone TEXT
);

CREATE TABLE IF NOT EXISTS commandes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    acheteur_id INTEGER NOT NULL REFERENCES passagers(id) ON DELETE RESTRICT,
    trajet_id INTEGER NOT NULL REFERENCES trajets(id) ON DELETE RESTRICT,
    statut TEXT NOT NULL DEFAULT 'en_attente'
        CHECK (statut IN ('en_attente', 'confirmee', 'annulee')),
    date_commande TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    supprimee_le TEXT,
    statut_avant_corbeille TEXT
        CHECK (statut_avant_corbeille IS NULL
            OR statut_avant_corbeille IN ('en_attente', 'confirmee', 'annulee'))
);

-- Comptes du personnel. Le rôle est contrôlé par le serveur : il ne provient
-- jamais d'un formulaire d'inscription ou de profil.
CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE COLLATE NOCASE,
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'utilisateur'
        CHECK (role IN ('utilisateur', 'gestionnaire', 'administrateur')),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS reservations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    commande_id INTEGER REFERENCES commandes(id) ON DELETE RESTRICT,
    trajet_id INTEGER NOT NULL REFERENCES trajets(id) ON DELETE RESTRICT,
    passager_id INTEGER NOT NULL REFERENCES passagers(id) ON DELETE RESTRICT,
    numero_place INTEGER NOT NULL CHECK (numero_place > 0),
    statut TEXT NOT NULL DEFAULT 'en_attente'
        CHECK (statut IN ('en_attente', 'confirmee', 'annulee')),
    date_reservation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    statut_avant_corbeille TEXT
        CHECK (statut_avant_corbeille IS NULL
            OR statut_avant_corbeille IN ('en_attente', 'confirmee', 'annulee'))
);

CREATE TABLE IF NOT EXISTS paiements (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    reservation_id INTEGER NOT NULL REFERENCES reservations(id) ON DELETE RESTRICT,
    montant INTEGER NOT NULL CHECK (montant >= 0),
    devise TEXT NOT NULL DEFAULT 'MGA',
    mode_paiement TEXT NOT NULL
        CHECK (mode_paiement IN ('especes', 'mobile_money', 'virement', 'autre')),
    statut TEXT NOT NULL DEFAULT 'en_attente'
        CHECK (statut IN ('en_attente', 'paye', 'echoue', 'rembourse')),
    date_paiement TEXT
);

CREATE INDEX IF NOT EXISTS idx_trajets_date_depart ON trajets(date_depart);
CREATE INDEX IF NOT EXISTS idx_reservations_passager_id ON reservations(passager_id);
CREATE INDEX IF NOT EXISTS idx_commandes_acheteur_id ON commandes(acheteur_id);
CREATE INDEX IF NOT EXISTS idx_commandes_trajet_id ON commandes(trajet_id);
CREATE INDEX IF NOT EXISTS idx_paiements_reservation_id ON paiements(reservation_id);
CREATE UNIQUE INDEX IF NOT EXISTS idx_reservations_place_active
    ON reservations(trajet_id, numero_place)
    WHERE statut <> 'annulee';

-- Compte de démonstration : admin@taxibrousse.test / Admin123!
INSERT OR IGNORE INTO users (id, nom, email, password_hash, role) VALUES
    (1, 'Administrateur', 'admin@taxibrousse.test', '$2y$10$eV5lGIfDEMXnEqDhGInRT.9AsDVpeC1WZUmRo8XyzASwcwCdgQYau', 'administrateur');

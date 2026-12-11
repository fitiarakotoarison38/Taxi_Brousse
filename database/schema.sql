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
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    email_verified_at TEXT,
    pending_email TEXT COLLATE NOCASE
);

CREATE TABLE IF NOT EXISTS user_preferences (
    user_id INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
    locale TEXT NOT NULL DEFAULT 'fr'
        CHECK (locale IN ('fr', 'en')),
    notifications_enabled INTEGER NOT NULL DEFAULT 1
        CHECK (notifications_enabled IN (0, 1)),
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS account_tokens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    purpose TEXT NOT NULL CHECK (purpose IN ('password_reset', 'email_verification')),
    token_hash TEXT NOT NULL UNIQUE,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at TEXT NOT NULL,
    used_at TEXT
);

CREATE TABLE IF NOT EXISTS account_token_requests (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email_hash TEXT NOT NULL,
    purpose TEXT NOT NULL CHECK (purpose IN ('password_reset', 'email_verification')),
    requested_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS audit_log (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
    action TEXT NOT NULL,
    entity_type TEXT,
    entity_id INTEGER,
    details_json TEXT NOT NULL DEFAULT '{}',
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS command_status_history (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    commande_id INTEGER NOT NULL REFERENCES commandes(id) ON DELETE RESTRICT,
    ancien_statut TEXT,
    nouveau_statut TEXT NOT NULL
        CHECK (nouveau_statut IN ('en_attente', 'confirmee', 'annulee')),
    user_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
    changed_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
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

CREATE TABLE IF NOT EXISTS form_idempotency (
    idempotency_key TEXT PRIMARY KEY,
    entity_type TEXT NOT NULL,
    entity_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    request_hash TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_trajets_date_depart ON trajets(date_depart);
CREATE INDEX IF NOT EXISTS idx_reservations_passager_id ON reservations(passager_id);
CREATE INDEX IF NOT EXISTS idx_commandes_acheteur_id ON commandes(acheteur_id);
CREATE INDEX IF NOT EXISTS idx_commandes_trajet_id ON commandes(trajet_id);
CREATE INDEX IF NOT EXISTS idx_paiements_reservation_id ON paiements(reservation_id);
CREATE INDEX IF NOT EXISTS idx_account_tokens_user_purpose ON account_tokens(user_id, purpose);
CREATE UNIQUE INDEX IF NOT EXISTS idx_users_pending_email_unique
    ON users(pending_email COLLATE NOCASE)
    WHERE pending_email IS NOT NULL;
CREATE INDEX IF NOT EXISTS idx_account_token_requests_email_purpose_date
    ON account_token_requests(email_hash, purpose, requested_at);
CREATE INDEX IF NOT EXISTS idx_audit_log_created_at ON audit_log(created_at DESC);
CREATE INDEX IF NOT EXISTS idx_audit_log_action ON audit_log(action);
CREATE INDEX IF NOT EXISTS idx_audit_log_user_id ON audit_log(user_id);
CREATE INDEX IF NOT EXISTS idx_command_status_history_order
    ON command_status_history(commande_id, changed_at, id);
CREATE UNIQUE INDEX IF NOT EXISTS idx_reservations_place_active
    ON reservations(trajet_id, numero_place)
    WHERE statut <> 'annulee';

-- Compte administrateur de démonstration :
-- admin@taxibrousse.test / Admin123!
INSERT OR IGNORE INTO users (nom, email, password_hash, role, email_verified_at) VALUES
    ('Administrateur', 'admin@taxibrousse.test', '$2y$10$eV5lGIfDEMXnEqDhGInRT.9AsDVpeC1WZUmRo8XyzASwcwCdgQYau', 'administrateur', CURRENT_TIMESTAMP);

INSERT OR IGNORE INTO gares (nom, ville) VALUES
    ('Gare TEST depart', 'Ville TEST'),
    ('Gare TEST arrivee', 'Ville TEST'),
    ('Gare TEST Antsirabe', 'Antsirabe'),
    ('Gare TEST Tamatave', 'Toamasina');

INSERT OR IGNORE INTO lignes (gare_depart_id, gare_arrivee_id)
SELECT depart.id, arrivee.id
FROM gares AS depart
CROSS JOIN gares AS arrivee
WHERE depart.nom = 'Gare TEST depart'
    AND depart.ville = 'Ville TEST'
    AND arrivee.nom IN (
        'Gare TEST arrivee',
        'Gare TEST Antsirabe',
        'Gare TEST Tamatave'
    )
    AND EXISTS (
        SELECT 1
        FROM gares AS gare_arrivee
        WHERE gare_arrivee.id = arrivee.id
            AND (
                (gare_arrivee.nom = 'Gare TEST arrivee' AND gare_arrivee.ville = 'Ville TEST')
                OR (gare_arrivee.nom = 'Gare TEST Antsirabe' AND gare_arrivee.ville = 'Antsirabe')
                OR (gare_arrivee.nom = 'Gare TEST Tamatave' AND gare_arrivee.ville = 'Toamasina')
            )
    );

INSERT OR IGNORE INTO vehicules (immatriculation, capacite) VALUES
    ('TEST-001', 12),
    ('TEST-002', 15),
    ('TEST-003', 20);

INSERT INTO chauffeurs (nom, telephone)
SELECT 'Chauffeur TEST 1', NULL
WHERE NOT EXISTS (SELECT 1 FROM chauffeurs WHERE nom = 'Chauffeur TEST 1');

INSERT INTO chauffeurs (nom, telephone)
SELECT 'Chauffeur TEST 2', NULL
WHERE NOT EXISTS (SELECT 1 FROM chauffeurs WHERE nom = 'Chauffeur TEST 2');

INSERT INTO chauffeurs (nom, telephone)
SELECT 'Chauffeur TEST 3', NULL
WHERE NOT EXISTS (SELECT 1 FROM chauffeurs WHERE nom = 'Chauffeur TEST 3');

INSERT INTO chauffeurs (nom, telephone)
SELECT 'Chauffeur TEST', NULL
WHERE NOT EXISTS (SELECT 1 FROM chauffeurs WHERE nom = 'Chauffeur TEST');

INSERT INTO passagers (nom, telephone)
SELECT 'Acheteur TEST', NULL
WHERE NOT EXISTS (SELECT 1 FROM passagers WHERE nom = 'Acheteur TEST');

INSERT INTO passagers (nom, telephone)
SELECT 'Voyageur TEST 1', NULL
WHERE NOT EXISTS (SELECT 1 FROM passagers WHERE nom = 'Voyageur TEST 1');

INSERT INTO passagers (nom, telephone)
SELECT 'Voyageur TEST 2', NULL
WHERE NOT EXISTS (SELECT 1 FROM passagers WHERE nom = 'Voyageur TEST 2');

INSERT INTO passagers (nom, telephone)
SELECT 'Acheteur TEST 2', NULL
WHERE NOT EXISTS (SELECT 1 FROM passagers WHERE nom = 'Acheteur TEST 2');

INSERT INTO passagers (nom, telephone)
SELECT 'Acheteur TEST 3', NULL
WHERE NOT EXISTS (SELECT 1 FROM passagers WHERE nom = 'Acheteur TEST 3');

INSERT INTO passagers (nom, telephone)
SELECT 'Acheteur TEST 4', NULL
WHERE NOT EXISTS (SELECT 1 FROM passagers WHERE nom = 'Acheteur TEST 4');

INSERT INTO passagers (nom, telephone)
SELECT 'Voyageur TEST 3', NULL
WHERE NOT EXISTS (SELECT 1 FROM passagers WHERE nom = 'Voyageur TEST 3');

INSERT INTO passagers (nom, telephone)
SELECT 'Voyageur TEST 4', NULL
WHERE NOT EXISTS (SELECT 1 FROM passagers WHERE nom = 'Voyageur TEST 4');

INSERT INTO passagers (nom, telephone)
SELECT 'Voyageur TEST 5', NULL
WHERE NOT EXISTS (SELECT 1 FROM passagers WHERE nom = 'Voyageur TEST 5');

INSERT INTO passagers (nom, telephone)
SELECT 'Voyageur TEST 6', NULL
WHERE NOT EXISTS (SELECT 1 FROM passagers WHERE nom = 'Voyageur TEST 6');

INSERT INTO passagers (nom, telephone)
SELECT 'Voyageur TEST 7', NULL
WHERE NOT EXISTS (SELECT 1 FROM passagers WHERE nom = 'Voyageur TEST 7');

INSERT INTO trajets (ligne_id, vehicule_id, chauffeur_id, date_depart)
SELECT ligne.id, vehicule.id, chauffeur.id, '2027-01-15 09:00:00'
FROM lignes AS ligne
JOIN gares AS depart ON depart.id = ligne.gare_depart_id
JOIN gares AS arrivee ON arrivee.id = ligne.gare_arrivee_id
CROSS JOIN vehicules AS vehicule
CROSS JOIN chauffeurs AS chauffeur
WHERE depart.nom = 'Gare TEST depart'
    AND depart.ville = 'Ville TEST'
    AND arrivee.nom = 'Gare TEST arrivee'
    AND arrivee.ville = 'Ville TEST'
    AND vehicule.immatriculation = 'TEST-001'
    AND chauffeur.nom = 'Chauffeur TEST 1'
    AND NOT EXISTS (
        SELECT 1
        FROM trajets
        WHERE ligne_id = ligne.id
            AND date_depart = '2027-01-15 09:00:00'
    );

INSERT INTO trajets (ligne_id, vehicule_id, chauffeur_id, date_depart)
SELECT ligne.id, vehicule.id, chauffeur.id, '2027-01-16 07:30:00'
FROM lignes AS ligne
JOIN gares AS depart ON depart.id = ligne.gare_depart_id
JOIN gares AS arrivee ON arrivee.id = ligne.gare_arrivee_id
CROSS JOIN vehicules AS vehicule
CROSS JOIN chauffeurs AS chauffeur
WHERE depart.nom = 'Gare TEST depart'
    AND depart.ville = 'Ville TEST'
    AND arrivee.nom = 'Gare TEST Antsirabe'
    AND arrivee.ville = 'Antsirabe'
    AND vehicule.immatriculation = 'TEST-002'
    AND chauffeur.nom = 'Chauffeur TEST 2'
    AND NOT EXISTS (
        SELECT 1
        FROM trajets
        WHERE ligne_id = ligne.id
            AND date_depart = '2027-01-16 07:30:00'
    );

INSERT INTO trajets (ligne_id, vehicule_id, chauffeur_id, date_depart)
SELECT ligne.id, vehicule.id, chauffeur.id, '2027-01-17 08:15:00'
FROM lignes AS ligne
JOIN gares AS depart ON depart.id = ligne.gare_depart_id
JOIN gares AS arrivee ON arrivee.id = ligne.gare_arrivee_id
CROSS JOIN vehicules AS vehicule
CROSS JOIN chauffeurs AS chauffeur
WHERE depart.nom = 'Gare TEST depart'
    AND depart.ville = 'Ville TEST'
    AND arrivee.nom = 'Gare TEST Tamatave'
    AND arrivee.ville = 'Toamasina'
    AND vehicule.immatriculation = 'TEST-003'
    AND chauffeur.nom = 'Chauffeur TEST 3'
    AND NOT EXISTS (
        SELECT 1
        FROM trajets
        WHERE ligne_id = ligne.id
            AND date_depart = '2027-01-17 08:15:00'
    );

INSERT INTO commandes (acheteur_id, trajet_id)
SELECT acheteur.id, trajet.id
FROM passagers AS acheteur
CROSS JOIN trajets AS trajet
JOIN lignes AS ligne ON ligne.id = trajet.ligne_id
JOIN gares AS depart ON depart.id = ligne.gare_depart_id
JOIN gares AS arrivee ON arrivee.id = ligne.gare_arrivee_id
WHERE acheteur.nom = 'Acheteur TEST'
    AND trajet.date_depart = '2027-01-15 09:00:00'
    AND depart.nom = 'Gare TEST depart'
    AND arrivee.nom = 'Gare TEST arrivee'
    AND NOT EXISTS (
        SELECT 1 FROM commandes
        WHERE acheteur_id = acheteur.id AND trajet_id = trajet.id
    );

INSERT INTO commandes (acheteur_id, trajet_id)
SELECT acheteur.id, trajet.id
FROM passagers AS acheteur
CROSS JOIN trajets AS trajet
JOIN lignes AS ligne ON ligne.id = trajet.ligne_id
JOIN gares AS depart ON depart.id = ligne.gare_depart_id
JOIN gares AS arrivee ON arrivee.id = ligne.gare_arrivee_id
WHERE acheteur.nom = 'Acheteur TEST 2'
    AND trajet.date_depart = '2027-01-15 09:00:00'
    AND depart.nom = 'Gare TEST depart'
    AND arrivee.nom = 'Gare TEST arrivee'
    AND NOT EXISTS (
        SELECT 1 FROM commandes
        WHERE acheteur_id = acheteur.id AND trajet_id = trajet.id
    );

INSERT INTO commandes (acheteur_id, trajet_id)
SELECT acheteur.id, trajet.id
FROM passagers AS acheteur
CROSS JOIN trajets AS trajet
JOIN lignes AS ligne ON ligne.id = trajet.ligne_id
JOIN gares AS depart ON depart.id = ligne.gare_depart_id
JOIN gares AS arrivee ON arrivee.id = ligne.gare_arrivee_id
WHERE acheteur.nom = 'Acheteur TEST 3'
    AND trajet.date_depart = '2027-01-16 07:30:00'
    AND depart.nom = 'Gare TEST depart'
    AND arrivee.nom = 'Gare TEST Antsirabe'
    AND NOT EXISTS (
        SELECT 1 FROM commandes
        WHERE acheteur_id = acheteur.id AND trajet_id = trajet.id
    );

INSERT INTO commandes (acheteur_id, trajet_id)
SELECT acheteur.id, trajet.id
FROM passagers AS acheteur
CROSS JOIN trajets AS trajet
JOIN lignes AS ligne ON ligne.id = trajet.ligne_id
JOIN gares AS depart ON depart.id = ligne.gare_depart_id
JOIN gares AS arrivee ON arrivee.id = ligne.gare_arrivee_id
WHERE acheteur.nom = 'Acheteur TEST 4'
    AND trajet.date_depart = '2027-01-17 08:15:00'
    AND depart.nom = 'Gare TEST depart'
    AND arrivee.nom = 'Gare TEST Tamatave'
    AND NOT EXISTS (
        SELECT 1 FROM commandes
        WHERE acheteur_id = acheteur.id AND trajet_id = trajet.id
    );

INSERT INTO reservations (commande_id, trajet_id, passager_id, numero_place)
SELECT commande.id, commande.trajet_id, passager.id, 1
FROM commandes AS commande
JOIN passagers AS acheteur ON acheteur.id = commande.acheteur_id
JOIN passagers AS passager ON passager.nom = 'Voyageur TEST 1'
JOIN trajets AS trajet ON trajet.id = commande.trajet_id
WHERE acheteur.nom = 'Acheteur TEST'
    AND trajet.date_depart = '2027-01-15 09:00:00'
    AND NOT EXISTS (
        SELECT 1 FROM reservations
        WHERE trajet_id = commande.trajet_id AND numero_place = 1
    );

INSERT INTO reservations (commande_id, trajet_id, passager_id, numero_place)
SELECT commande.id, commande.trajet_id, passager.id, 2
FROM commandes AS commande
JOIN passagers AS acheteur ON acheteur.id = commande.acheteur_id
JOIN passagers AS passager ON passager.nom = 'Voyageur TEST 2'
JOIN trajets AS trajet ON trajet.id = commande.trajet_id
WHERE acheteur.nom = 'Acheteur TEST'
    AND trajet.date_depart = '2027-01-15 09:00:00'
    AND NOT EXISTS (
        SELECT 1 FROM reservations
        WHERE trajet_id = commande.trajet_id AND numero_place = 2
    );

INSERT INTO reservations (commande_id, trajet_id, passager_id, numero_place)
SELECT commande.id, commande.trajet_id, passager.id, 3
FROM commandes AS commande
JOIN passagers AS acheteur ON acheteur.id = commande.acheteur_id
JOIN passagers AS passager ON passager.nom = 'Voyageur TEST 3'
JOIN trajets AS trajet ON trajet.id = commande.trajet_id
WHERE acheteur.nom = 'Acheteur TEST 2'
    AND trajet.date_depart = '2027-01-15 09:00:00'
    AND NOT EXISTS (
        SELECT 1 FROM reservations
        WHERE trajet_id = commande.trajet_id AND numero_place = 3
    );

INSERT INTO reservations (commande_id, trajet_id, passager_id, numero_place)
SELECT commande.id, commande.trajet_id, passager.id, 1
FROM commandes AS commande
JOIN passagers AS acheteur ON acheteur.id = commande.acheteur_id
JOIN passagers AS passager ON passager.nom = 'Voyageur TEST 4'
JOIN trajets AS trajet ON trajet.id = commande.trajet_id
WHERE acheteur.nom = 'Acheteur TEST 3'
    AND trajet.date_depart = '2027-01-16 07:30:00'
    AND NOT EXISTS (
        SELECT 1 FROM reservations
        WHERE trajet_id = commande.trajet_id AND numero_place = 1
    );

INSERT INTO reservations (commande_id, trajet_id, passager_id, numero_place)
SELECT commande.id, commande.trajet_id, passager.id, 2
FROM commandes AS commande
JOIN passagers AS acheteur ON acheteur.id = commande.acheteur_id
JOIN passagers AS passager ON passager.nom = 'Voyageur TEST 5'
JOIN trajets AS trajet ON trajet.id = commande.trajet_id
WHERE acheteur.nom = 'Acheteur TEST 3'
    AND trajet.date_depart = '2027-01-16 07:30:00'
    AND NOT EXISTS (
        SELECT 1 FROM reservations
        WHERE trajet_id = commande.trajet_id AND numero_place = 2
    );

INSERT INTO reservations (commande_id, trajet_id, passager_id, numero_place)
SELECT commande.id, commande.trajet_id, passager.id, 1
FROM commandes AS commande
JOIN passagers AS acheteur ON acheteur.id = commande.acheteur_id
JOIN passagers AS passager ON passager.nom = 'Voyageur TEST 6'
JOIN trajets AS trajet ON trajet.id = commande.trajet_id
WHERE acheteur.nom = 'Acheteur TEST 4'
    AND trajet.date_depart = '2027-01-17 08:15:00'
    AND NOT EXISTS (
        SELECT 1 FROM reservations
        WHERE trajet_id = commande.trajet_id AND numero_place = 1
    );

INSERT INTO reservations (commande_id, trajet_id, passager_id, numero_place)
SELECT commande.id, commande.trajet_id, passager.id, 2
FROM commandes AS commande
JOIN passagers AS acheteur ON acheteur.id = commande.acheteur_id
JOIN passagers AS passager ON passager.nom = 'Voyageur TEST 7'
JOIN trajets AS trajet ON trajet.id = commande.trajet_id
WHERE acheteur.nom = 'Acheteur TEST 4'
    AND trajet.date_depart = '2027-01-17 08:15:00'
    AND NOT EXISTS (
        SELECT 1 FROM reservations
        WHERE trajet_id = commande.trajet_id AND numero_place = 2
    );

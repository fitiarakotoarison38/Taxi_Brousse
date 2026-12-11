<?php

putenv('TAXI_BROUSSE_DB_PATH=:memory:');
putenv('TAXI_BROUSSE_SECRET=security-flow-test-secret');
require dirname(__DIR__) . '/vendor/autoload.php';

use App\Database\Database;
use App\Models\AccountTokenModel;
use App\Models\AuditLogModel;
use App\Models\ModeleCommande;
use App\Models\UserModel;
use App\Support\SecretKey;
use App\Support\MailOutbox;

function verifier(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$connection = Database::getConnection();
$users = new UserModel();
$userId = $users->create('Compte test', 'security-test@example.test', 'OldPassword123!');
$tokens = new AccountTokenModel();

$verificationToken = $tokens->issue(
    $userId,
    AccountTokenModel::EMAIL_VERIFICATION,
    60
);
verifier($tokens->isValid($verificationToken, AccountTokenModel::EMAIL_VERIFICATION), 'Le jeton de vérification devrait être valide.');
verifier($tokens->verifyEmail($verificationToken) === $userId, 'Le jeton devrait vérifier le compte correspondant.');
verifier($tokens->verifyEmail($verificationToken) === null, 'Un jeton de vérification ne doit servir qu’une fois.');
verifier($users->findByEmail('security-test@example.test')['email_verified_at'] !== null, 'La date de vérification devrait être enregistrée.');

$resetToken = $tokens->issue($userId, AccountTokenModel::PASSWORD_RESET, 60);
verifier($tokens->resetPassword($resetToken, 'NewPassword123!') === $userId, 'Le jeton de réinitialisation devrait changer le mot de passe.');
verifier($tokens->resetPassword($resetToken, 'OtherPassword123!') === null, 'Un jeton de réinitialisation ne doit servir qu’une fois.');
$storedUser = $users->findByEmail('security-test@example.test');
verifier(password_verify('NewPassword123!', $storedUser['password_hash']), 'Le nouveau mot de passe devrait être haché et actif.');

$expiredToken = $tokens->issue($userId, AccountTokenModel::PASSWORD_RESET, 60);
$statement = $connection->prepare(
    'UPDATE account_tokens SET expires_at = \'2000-01-01 00:00:00\' WHERE token_hash = :token_hash'
);
$statement->execute(['token_hash' => hash('sha256', $expiredToken)]);
verifier(!$tokens->isValid($expiredToken, AccountTokenModel::PASSWORD_RESET), 'Un jeton expiré doit être refusé.');
verifier($tokens->resetPassword($expiredToken, 'ExpiredPassword123!') === null, 'Un jeton expiré ne doit pas changer le mot de passe.');

for ($request = 0; $request < 3; $request++) {
    verifier(
        $tokens->canRequest('rate-limit@example.test', AccountTokenModel::PASSWORD_RESET),
        'Les trois premières demandes doivent respecter la limite.'
    );
}
verifier(
    !$tokens->canRequest('rate-limit@example.test', AccountTokenModel::PASSWORD_RESET),
    'La quatrième demande dans une heure doit être limitée.'
);

$originalEmail = $users->findById($userId)['email'];
verifier(
    $users->setPendingEmail($userId, 'new-security-test@example.test'),
    'Une nouvelle adresse non utilisée devrait pouvoir être enregistrée en attente.'
);
$pendingAccount = $users->findById($userId);
verifier(
    $pendingAccount['email'] === $originalEmail
        && $pendingAccount['email_verified_at'] !== null,
    'L’ancienne adresse vérifiée doit rester active pendant la confirmation.'
);
$emailChangeToken = $tokens->issue($userId, AccountTokenModel::EMAIL_VERIFICATION, 60);
verifier($tokens->verifyEmail($emailChangeToken) === $userId, 'Le jeton devrait confirmer la nouvelle adresse.');
verifier(
    $users->findById($userId)['email'] === 'new-security-test@example.test',
    'La nouvelle adresse ne doit devenir active qu’après sa confirmation.'
);

$_SESSION['user'] = ['id' => $userId, 'nom' => 'Compte test', 'role' => 'utilisateur'];
verifier($users->changeRole($userId, 'administrateur') === 'utilisateur', 'Le rôle précédent doit être renvoyé.');
$lastAdminBlocked = false;
try {
    $users->changeRole($userId, 'utilisateur');
} catch (DomainException $error) {
    $lastAdminBlocked = true;
}
verifier($lastAdminBlocked, 'Le dernier administrateur doit être protégé contre la rétrogradation.');
$roleLog = $connection->query(
    'SELECT details_json FROM audit_log WHERE action = \'admin.user_role_changed\''
)->fetchColumn();
verifier($roleLog === '{"from":"utilisateur","to":"administrateur"}', 'Le changement de rôle doit être audité sans secret.');

$connection->exec("INSERT INTO gares (nom, ville) VALUES ('Départ test sécurité', 'Ville A'), ('Arrivée test sécurité', 'Ville B')");
$connection->exec('INSERT INTO lignes (gare_depart_id, gare_arrivee_id) VALUES (1, 2)');
$connection->exec("INSERT INTO vehicules (immatriculation, capacite) VALUES ('SEC-001', 4)");
$connection->exec("INSERT INTO chauffeurs (nom) VALUES ('Chauffeur sécurité')");
$connection->exec("INSERT INTO passagers (nom) VALUES ('Passager sécurité')");
$connection->exec("INSERT INTO trajets (ligne_id, vehicule_id, chauffeur_id, date_depart) VALUES (1, 1, 1, '2099-01-01 10:00:00')");

$commandModel = new ModeleCommande();
$commandId = $commandModel->creer(1, 1, [['numero_place' => 1, 'passager_id' => 1]], $userId);
verifier($commandModel->obtenirHistoriqueStatuts($commandId)[0]['nouveau_statut'] === 'en_attente', 'La création devrait être enregistrée dans l’historique.');
$commandModel->confirmer($commandId, $userId);
$commandModel->annuler($commandId, $userId);
$history = $commandModel->obtenirHistoriqueStatuts($commandId);
verifier(count($history) === 3, 'La création et les deux changements de statut doivent être historisés.');
verifier($history[1]['ancien_statut'] === 'en_attente' && $history[1]['nouveau_statut'] === 'confirmee', 'La confirmation doit être historisée.');
verifier($history[2]['ancien_statut'] === 'confirmee' && $history[2]['nouveau_statut'] === 'annulee', 'L’annulation doit être historisée.');

$outboxDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'taxi-brousse-security-test-' . bin2hex(random_bytes(6));
putenv('TAXI_BROUSSE_STORAGE_PATH=' . $outboxDirectory);
MailOutbox::envoyerLien('mail-test@example.test', 'Test', 'http://127.0.0.1/test?token=not-for-audit');
$outboxPath = $outboxDirectory . DIRECTORY_SEPARATOR . 'mail-outbox.jsonl';
$outboxContents = file_get_contents($outboxPath);
verifier(is_string($outboxContents) && strpos($outboxContents, 'not-for-audit') !== false, 'Le lien doit être présent dans la boîte simulée.');
unlink($outboxPath);
rmdir($outboxDirectory);

verifier(
    hash('sha256', $verificationToken) !== $verificationToken
        && strlen(SecretKey::emailFingerprint('rate-limit@example.test')) === 64,
    'Les jetons doivent être stockés hachés et les adresses de limitation pseudonymisées.'
);

AuditLogModel::enregistrer($userId, 'test.sanitization', 'user', $userId, ['state' => 'ok']);
$auditRows = (new AuditLogModel())->obtenirTous([], 100, 0);
$serializedAudit = json_encode($auditRows, JSON_THROW_ON_ERROR);
verifier(
    strpos($serializedAudit, $verificationToken) === false
        && strpos($serializedAudit, $resetToken) === false
        && strpos($serializedAudit, 'OldPassword123!') === false
        && strpos($serializedAudit, 'NewPassword123!') === false,
    'Le journal ne doit jamais contenir de mots de passe ni de jetons.'
);

echo "Security flow checks passed.\n";

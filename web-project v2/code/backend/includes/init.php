<?php
/*
 * Chargé en tête de chaque page : configuration, session, connexion PDO,
 * fonctions utilitaires et contrôle d'accès.
 */
require_once __DIR__ . '/../config.php';

session_start(['use_strict_mode' => true, 'cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
header('Cache-Control: no-store');

// Dernier recours pour les erreurs SQL sans traitement spécifique.
set_exception_handler(function (Throwable $erreur): void {
    if (!$erreur instanceof PDOException) throw $erreur;
    if (db()->inTransaction()) db()->rollBack();
    error_log('Erreur SQL ' . $erreur->getCode());
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['erreurs' => [db_error($erreur)], 'messages' => [],
                      'utilisateur' => user(), 'club' => null, 'csrf' => csrf_token()]);
});

/* ---------- Connexion PDO ---------- */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            if ($socket = getenv('CLUBS_SOCKET')) {
                $dsn = 'mysql:unix_socket=' . $socket . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            }
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            // Même fuseau horaire pour PHP et MySQL (NOW(), CURDATE())
            $pdo->exec("SET time_zone = '" . date('P') . "'");
        } catch (PDOException $e) {
            http_response_code(500);
            exit('Connexion MySQL impossible. Vérifiez config.php et la base.');
        }
    }
    return $pdo;
}

/** Exécute une requête préparée et renvoie le PDOStatement. */
function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}


// Toutes les pages utilisent le même format de réponse.
function repondre(array $donnees = [], array $erreurs = []): never
{
    header('Content-Type: application/json; charset=utf-8');
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    echo json_encode([
        'utilisateur' => user(),
        'club' => club_responsable(),
        'csrf' => csrf_token(),
        'messages' => $messages,
        'erreurs' => $erreurs,
        'donnees' => $donnees
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Le navigateur choisit la page à afficher après une opération.
function terminer(): never
{
    repondre();
}

function date_fr(?string $d): string
{
    return $d ? date('d/m/Y', strtotime($d)) : '';
}

function heure(?string $h): string
{
    return $h ? substr($h, 0, 5) : '';
}

function money(float|string|null $m): string
{
    return number_format((float) $m, 2, ',', ' ') . ' DH';
}

/* ---------- Messages flash ---------- */
function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function check_csrf(): void
{
    if (!isset($_SESSION['csrf']) || !is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
        http_response_code(400);
        exit('Requête invalide (jeton CSRF). Rechargez la page.');
    }
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/* ---------- Validation côté serveur ---------- */
function post(string $k): string
{
    return trim((string) ($_POST[$k] ?? ''));
}

function valid_date(string $d): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt && $dt->format('Y-m-d') === $d;
}

function valid_time(string $h): bool
{
    return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $h);
}

/** Traduit une erreur PDO en message clair pour l'utilisateur. */
function db_error(PDOException $e): string
{
    $info = $e->errorInfo;
    if (($info[0] ?? '') === '45000') {           // SIGNAL d'un déclencheur
        return $info[2];
    }
    $code = $info[1] ?? 0;
    return match ((int) $code) {
        1062    => 'Cette valeur existe déjà (doublon).',
        1451    => 'Suppression impossible : cet élément est utilisé ailleurs dans la base.',
        1452    => 'Référence invalide : l\'élément lié n\'existe pas.',
        3819, 4025 => 'Une contrainte de la base n\'est pas respectée.',
        default => 'Erreur de la base de données.',
    };
}

/* ---------- Authentification et rôles ---------- */
function user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_admin(): bool
{
    return (user()['role'] ?? '') === 'admin';
}

function is_etudiant(): bool
{
    return (user()['role'] ?? '') === 'etudiant';
}

/** Club dirigé par l'étudiant connecté (relu en base à chaque requête), ou null. */
function club_responsable(): ?array
{
    static $club = false;
    if ($club === false) {
        $club = null;
        if (is_etudiant()) {
            $club = q('SELECT num_club, nom FROM club WHERE code_responsable = ?', [user()['code']])->fetch() ?: null;
        }
    }
    return $club;
}

function require_login(): void
{
    if (!user()) {
        flash('error', 'Veuillez vous connecter.');
        http_response_code(401);
        exit('Veuillez vous connecter.');
    }
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        exit('Accès réservé à l\'administrateur.');
    }
}

function require_etudiant(): void
{
    require_login();
    if (is_etudiant() && !q('SELECT 1 FROM etudiant WHERE code_etudiant = ?', [user()['code']])->fetchColumn()) {
        unset($_SESSION['user']);
        http_response_code(401);
        exit('Veuillez vous connecter.');
    }
    if (!is_etudiant()) {
        http_response_code(403);
        exit('Accès réservé aux étudiants.');
    }
}

/** RG14 : renvoie le club du responsable connecté, sinon accès refusé. */
function require_responsable(): array
{
    require_etudiant();
    $club = club_responsable();
    if (!$club) {
        http_response_code(403);
        exit('Accès réservé aux responsables de club.');
    }
    return $club;
}

#!/bin/sh
set -eu
: "${MYSQLHOST:?}" "${MYSQLPORT:?}" "${MYSQLDATABASE:?}" "${MYSQLUSER:?}" "${MYSQLPASSWORD:?}"
# Le nom est inséré comme identifiant SQL dans GRANT.
case "$MYSQLDATABASE" in
    *[!a-zA-Z0-9_-]*) echo "Nom de base invalide" >&2; exit 1 ;;
esac
export MYSQL_PWD="$MYSQLPASSWORD"
sql() {
    mysql --skip-ssl --protocol=tcp -h "$MYSQLHOST" -P "$MYSQLPORT" -u "$MYSQLUSER" -D "$MYSQLDATABASE" -N -B "$@"
}
# Base dédiée au site. Ne jamais réimporter sur une base déjà remplie.
if [ "$(sql -e 'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE()')" = 0 ]; then
    sed '/^CREATE DATABASE /d; /^USE /d' /opt/base.sql | sql
fi
# Bloquer tout démarrage sur des comptes de démonstration publics.
php -r '
require "/var/www/html/backend/config.php";
$db = new PDO("mysql:host=".DB_HOST.";port=".DB_PORT.";dbname=".DB_NAME, DB_USER, DB_PASS);
if ($db->query("SELECT COUNT(*) FROM information_schema.triggers WHERE trigger_schema=DATABASE()")->fetchColumn() < 6) exit(1);
$secrets = [getenv("ADMIN_SECRET"),getenv("STUDENT_SECRET"),getenv("MANAGER_SECRET"),getenv("MYSQLPASSWORD")];
if (count(array_unique($secrets)) !== 4 || strlen(getenv("MANAGER_SECRET")) < 16) exit(1);
foreach (["administrateur"=>"ADMIN_SECRET","etudiant"=>"STUDENT_SECRET"] as $table=>$variable) {
    $secret = getenv($variable);
    if (strlen($secret) < 16 || $secret === getenv("MYSQLPASSWORD") || getenv("ADMIN_SECRET") === getenv("STUDENT_SECRET")) exit(1);
    foreach ($db->query("SELECT DISTINCT mot_de_passe FROM ".$table) as $row) {
        $hash = $row["mot_de_passe"];
        if (password_verify("Admin@2026",$hash) || password_verify("Etudiant@2026",$hash)) {
            if ($table === "etudiant") {
                $db->prepare("UPDATE etudiant SET mot_de_passe=? WHERE mot_de_passe=? AND code_etudiant IN (SELECT code_responsable FROM club)")->execute([password_hash(getenv("MANAGER_SECRET"),PASSWORD_DEFAULT),$hash]);
            }
            $db->prepare("UPDATE ".$table." SET mot_de_passe=? WHERE mot_de_passe=?")->execute([password_hash($secret,PASSWORD_DEFAULT),$hash]);
        }
    }
}'
# Apache utilise un compte limité aux opérations de l’application.
app_password=$(php -r 'echo bin2hex(random_bytes(24));')
sql <<SQL
CREATE USER IF NOT EXISTS 'clubs_app'@'%' IDENTIFIED BY '$app_password';
ALTER USER 'clubs_app'@'%' IDENTIFIED BY '$app_password';
GRANT SELECT, INSERT, UPDATE, DELETE ON \`$MYSQLDATABASE\`.* TO 'clubs_app'@'%';
SQL
unset MANAGER_SECRET MYSQL_PWD ADMIN_SECRET STUDENT_SECRET
export MYSQLUSER=clubs_app
export MYSQLPASSWORD="$app_password"
unset app_password
exec apache2-foreground

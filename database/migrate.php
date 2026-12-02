<?php
/**
 * GREEN CONECTA - Executor de migracoes
 * Uso:  php database/migrate.php
 * Executa, em ordem, todos os arquivos .sql da pasta database/.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit("Este script deve ser executado via linha de comando.\n");
}

$config = require __DIR__ . '/../api/config/config.php';
$db = $config['db'];

$dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $db['host'], $db['port'], $db['name'], $db['charset']);

try {
    $pdo = new PDO($dsn, $db['user'], $db['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Throwable $e) {
    exit("Falha ao conectar em {$db['host']}/{$db['name']}: " . $e->getMessage() . "\n");
}

echo "Conectado a {$db['host']} / {$db['name']}\n\n";

$files = glob(__DIR__ . '/*.sql');
sort($files);

foreach ($files as $file) {
    $name = basename($file);
    echo "-> Executando {$name} ... ";
    $sql = file_get_contents($file);
    $count = runSql($pdo, $sql);
    echo "OK ({$count} comandos)\n";
}

echo "\nMigracao concluida com sucesso.\n";

/**
 * Divide o script em comandos e executa cada um.
 * Ignora linhas de comentario iniciadas por '--' e '#'.
 */
function runSql(PDO $pdo, string $sql): int
{
    // Remove comentarios de linha
    $lines = preg_split('/\r\n|\r|\n/', $sql);
    $clean = [];
    foreach ($lines as $line) {
        $trim = ltrim($line);
        if ($trim === '' || strpos($trim, '--') === 0 || strpos($trim, '#') === 0) {
            continue;
        }
        $clean[] = $line;
    }
    $sql = implode("\n", $clean);

    $executed = 0;
    foreach (explode(';', $sql) as $statement) {
        $statement = trim($statement);
        if ($statement === '') {
            continue;
        }
        $pdo->exec($statement);
        $executed++;
    }
    return $executed;
}

<?php
// config/database.php — Opens the database connection and creates $pdo.

$requiredVariables = ['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASSWORD'];
$databaseConfig = [];
$missingVariables = [];

foreach ($requiredVariables as $variable) {
    $value = getenv($variable);
    if ($value === false || trim($value) === '') {
        $missingVariables[] = $variable;
    } else {
        $databaseConfig[$variable] = $value;
    }
}

if ($missingVariables) {
    error_log('[Database configuration error] Missing required environment variables: ' . implode(', ', $missingVariables));
    http_response_code(500);
    exit('Database connection failed. Please check the deployment environment settings.');
}

$host     = $databaseConfig['DB_HOST'];
$dbname   = $databaseConfig['DB_NAME'];
$username = $databaseConfig['DB_USER'];
$password = $databaseConfig['DB_PASSWORD'];
$port     = getenv('DB_PORT');
$port     = ($port === false || trim($port) === '') ? '3306' : $port;
$charset  = 'utf8mb4';

$pdoOptions = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::ATTR_TIMEOUT            => 30,
];

$sslCaBase64 = getenv('DB_SSL_CA_BASE64');
$sslCaFile = null;

if ($sslCaBase64 !== false && trim($sslCaBase64) !== '') {
    $sslCa = base64_decode($sslCaBase64, true);
    if (
        $sslCa === false
        || strpos($sslCa, '-----BEGIN CERTIFICATE-----') === false
        || strpos($sslCa, '-----END CERTIFICATE-----') === false
    ) {
        error_log('[Database configuration error] DB_SSL_CA_BASE64 must contain a base64-encoded PEM CA certificate bundle.');
        http_response_code(500);
        exit('Database connection failed. Please check the deployment environment settings.');
    }

    $sslCaFile = tempnam(sys_get_temp_dir(), 'mysql-ca-');
    if ($sslCaFile === false || file_put_contents($sslCaFile, $sslCa) === false) {
        if ($sslCaFile !== false && file_exists($sslCaFile)) {
            unlink($sslCaFile);
        }
        error_log('[Database configuration error] Could not write the temporary TLS CA certificate file.');
        http_response_code(500);
        exit('Database connection failed. Please check the deployment environment settings.');
    }

    $pdoOptions[PDO::MYSQL_ATTR_SSL_CA] = $sslCaFile;
    $pdoOptions[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
} else {
    $pdoOptions[PDO::MYSQL_ATTR_SSL_CA] = '/etc/ssl/certs/ca-certificates.crt';
    $pdoOptions[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
}

$dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset={$charset}";
$connectionError = null;

try {
    $pdo = new PDO($dsn, $username, $password, $pdoOptions);
} catch (PDOException $exception) {
    $connectionError = $exception;
} finally {
    if ($sslCaFile !== null && file_exists($sslCaFile)) {
        unlink($sslCaFile);
    }
}

if ($connectionError !== null) {
    error_log('[Database connection error] ' . $connectionError->getMessage());
    http_response_code(500);
    exit('Database connection failed. Please check the deployment environment settings.');
}
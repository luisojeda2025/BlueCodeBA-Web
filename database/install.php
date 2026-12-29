<?php
declare(strict_types=1);

$host = '127.0.0.1';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host={$host};charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    $schema = file_get_contents(__DIR__ . '/schema.sql');
    $seed   = file_get_contents(__DIR__ . '/seed.sql');

    $runSql = function (PDO $pdo, string $sql): void {
        $lines = preg_split('/\R/', $sql);
        $buffer = '';
        foreach ($lines as $line) {
            $trim = trim($line);
            if ($trim === '' || strpos($trim, '--') === 0) {
                continue;
            }
            $buffer .= $line . "\n";
            if (substr($trim, -1) === ';') {
                $pdo->exec($buffer);
                $buffer = '';
            }
        }
        if (trim($buffer) !== '') {
            $pdo->exec($buffer);
        }
    };

    $runSql($pdo, $schema);
    $runSql($pdo, $seed);

    $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
    $hash = password_hash('BlueCodeBA@2027!', $algo);

    $stmt = $pdo->prepare(
        'INSERT IGNORE INTO users (id, full_name, email, password_hash, role_label, is_super_admin, is_active)
         VALUES (1, ?, ?, ?, ?, 1, 1)'
    );
    $stmt->execute(['Luis Ojeda (Super Admin)', 'admin@bluecodeba.com', $hash, 'Super Admin']);

    $permStmt = $pdo->prepare(
        'INSERT IGNORE INTO user_permissions (user_id, module_id, can_view, can_create, can_edit, can_delete, can_export)
         VALUES (1, ?, 1, 1, 1, 1, 1)'
    );
    for ($m = 1; $m <= 10; $m++) {
        $permStmt->execute([$m]);
    }

    // Create sample demo files in storage/demos so downloads work immediately
    $demoDir = dirname(__DIR__) . '/storage/demos';
    if (!is_dir($demoDir)) {
        mkdir($demoDir, 0755, true);
    }
    $samples = [
        'BC-BAR_Setup_Trial_v3.4.exe' => "BlueCodeBA BC-BAR v3.4.0 Trial Installer (15 Days Valid)\r\nBuild: 2027-Release-Candidate\r\n",
        'BioZ_Analyzer_Trial_v1.8.exe' => "BlueCodeBA BioZ Analyzer v1.8.2 Trial Installer (15 Days Valid)\r\n",
        'BC-Retail_Trial_v2.6.exe' => "BlueCodeBA BC-Retail POS v2.6.1 Trial Installer (15 Days Valid)\r\n",
        'TrackFleet_Demo_v1.4.zip' => "PK\x03\x04BlueCodeBA TrackFleet Demo Package",
        'BlueVault_WatchDog_v1.2.zip' => "PK\x03\x04BlueCodeBA BlueVault WatchDog Demo Package",
        'BC-PayGateway_SDK_v1.0.5.zip' => "PK\x03\x04BlueCodeBA BC-PayGateway SDK Demo Package",
    ];
    foreach ($samples as $file => $content) {
        $path = $demoDir . '/' . $file;
        if (!file_exists($path)) {
            file_put_contents($path, $content);
        }
    }

    echo "DB installed & seeded successfully.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Install error: " . $e->getMessage() . "\n");
    exit(1);
}

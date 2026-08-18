<?php

declare(strict_types=1);

function mx_bootstrap_ensure_user(
    mysqli $db,
    string $usuario,
    string $passwordPlain,
    string $rol,
    ?int $localId = null,
    string $telefono = ''
): void {
    $escU = mysqli_real_escape_string($db, $usuario);
    $chk = mysqli_query($db, "SELECT id FROM usuarios WHERE usuario='{$escU}' LIMIT 1");
    if ($chk && mysqli_num_rows($chk) > 0) {
        return;
    }

    $hash = password_hash($passwordPlain, PASSWORD_DEFAULT);
    $pe = mysqli_real_escape_string($db, $hash);
    $rolEsc = mysqli_real_escape_string($db, $rol);
    $telEsc = mysqli_real_escape_string($db, $telefono);
    $lidSql = $localId === null ? 'NULL' : (string) (int) $localId;
    mysqli_query($db, "INSERT INTO usuarios (usuario, password, rol, local_id, telefono) VALUES (
        '{$escU}', '{$pe}', '{$rolEsc}', {$lidSql}, '{$telEsc}'
    )");
}

function mx_db_add_column_if_missing(mysqli $db, string $table, string $column, string $definition): void
{
    $tableEsc = mysqli_real_escape_string($db, $table);
    $columnEsc = mysqli_real_escape_string($db, $column);
    $sql = "SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = '{$tableEsc}'
              AND COLUMN_NAME = '{$columnEsc}'
            LIMIT 1";
    $res = mysqli_query($db, $sql);
    if ($res && mysqli_num_rows($res) > 0) {
        return;
    }

    mysqli_query($db, "ALTER TABLE `{$tableEsc}` ADD COLUMN `{$columnEsc}` {$definition}");
}

function mx_bootstrap(mysqli $db): void
{
    mysqli_query($db, "
        CREATE TABLE IF NOT EXISTS usuarios (
            id INT AUTO_INCREMENT PRIMARY KEY,
            usuario VARCHAR(80) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            rol VARCHAR(40) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    mysqli_query($db, "
        CREATE TABLE IF NOT EXISTS productos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nombre VARCHAR(120) NOT NULL,
            precio DECIMAL(10,2) NOT NULL DEFAULT 0,
            categoria VARCHAR(60) NOT NULL DEFAULT 'General',
            stock INT NOT NULL DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    mx_db_add_column_if_missing($db, 'productos', 'categoria', "VARCHAR(60) NOT NULL DEFAULT 'General'");
    mx_db_add_column_if_missing($db, 'productos', 'stock', 'INT NOT NULL DEFAULT 0');
    mx_db_add_column_if_missing($db, 'productos', 'es_combo', 'TINYINT(1) NOT NULL DEFAULT 0');
    mx_db_add_column_if_missing($db, 'productos', 'combo_detalle', 'TEXT NULL');
    mx_db_add_column_if_missing($db, 'productos', 'codigo_barras', 'VARCHAR(32) NULL');
    mx_db_add_column_if_missing($db, 'productos', 'imagen_key', "VARCHAR(40) NOT NULL DEFAULT 'sku'");
    mx_db_add_column_if_missing($db, 'productos', 'descripcion', 'TEXT NULL');
    mx_db_add_column_if_missing($db, 'usuarios', 'local_id', 'INT NULL');
    mx_db_add_column_if_missing($db, 'usuarios', 'email', "VARCHAR(120) NOT NULL DEFAULT ''");
    mx_db_add_column_if_missing($db, 'usuarios', 'telefono', "VARCHAR(20) NOT NULL DEFAULT ''");
    mx_db_add_column_if_missing($db, 'usuarios', 'dni', "VARCHAR(16) NOT NULL DEFAULT ''");
    mx_db_add_column_if_missing($db, 'usuarios', 'whatsapp_promos', 'TINYINT(1) NOT NULL DEFAULT 0');

    mysqli_query($db, "
        CREATE TABLE IF NOT EXISTS locales (
            id INT AUTO_INCREMENT PRIMARY KEY,
            codigo VARCHAR(12) NOT NULL UNIQUE,
            nombre VARCHAR(120) NOT NULL,
            distrito VARCHAR(80) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    mysqli_query($db, "
        CREATE TABLE IF NOT EXISTS stock_local (
            local_id INT NOT NULL,
            producto_id INT NOT NULL,
            stock INT NOT NULL DEFAULT 0,
            PRIMARY KEY (local_id, producto_id),
            INDEX idx_producto (producto_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    mysqli_query($db, "
        CREATE TABLE IF NOT EXISTS clientes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nombre VARCHAR(120) NOT NULL,
            telefono VARCHAR(40) DEFAULT '',
            email VARCHAR(120) DEFAULT '',
            segmento VARCHAR(40) DEFAULT 'Retail',
            creado_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    mx_db_add_column_if_missing($db, 'clientes', 'distrito', "VARCHAR(80) NOT NULL DEFAULT ''");
    mx_db_add_column_if_missing($db, 'clientes', 'direccion_ref', "VARCHAR(200) NOT NULL DEFAULT ''");

    mysqli_query($db, "
        CREATE TABLE IF NOT EXISTS ventas (
            id INT AUTO_INCREMENT PRIMARY KEY,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            total DECIMAL(10,2) NOT NULL DEFAULT 0,
            usuario VARCHAR(80) NOT NULL,
            canal ENUM('mostrador','delivery','app') NOT NULL DEFAULT 'mostrador',
            estado VARCHAR(20) NOT NULL DEFAULT 'completada'
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    mx_db_add_column_if_missing($db, 'ventas', 'local_id', 'INT NOT NULL DEFAULT 1');
    mx_db_add_column_if_missing($db, 'ventas', 'medio_pago', "VARCHAR(30) NOT NULL DEFAULT 'efectivo'");
    mx_db_add_column_if_missing($db, 'ventas', 'qr_referencia', "VARCHAR(64) NOT NULL DEFAULT ''");
    mx_db_add_column_if_missing($db, 'ventas', 'eta_minutos', 'INT NOT NULL DEFAULT 0');
    mx_db_add_column_if_missing($db, 'ventas', 'eta_limite_at', 'DATETIME NULL');
    mx_db_add_column_if_missing($db, 'ventas', 'cliente_ref', "VARCHAR(120) NOT NULL DEFAULT ''");
    mx_db_add_column_if_missing($db, 'ventas', 'cliente_ubicacion', "VARCHAR(255) NOT NULL DEFAULT ''");
    mx_db_add_column_if_missing($db, 'ventas', 'estado_pago', "VARCHAR(20) NOT NULL DEFAULT 'confirmado'");
    mx_db_add_column_if_missing($db, 'ventas', 'estado_pedido', "VARCHAR(20) NOT NULL DEFAULT 'entregado'");

    mysqli_query($db, "
        CREATE TABLE IF NOT EXISTS mx_checkout_pending (
            id CHAR(32) NOT NULL,
            usuario VARCHAR(80) NOT NULL,
            payload_json MEDIUMTEXT NOT NULL,
            total DECIMAL(10,2) NOT NULL,
            preference_id VARCHAR(80) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            INDEX idx_pref (preference_id),
            INDEX idx_user (usuario)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    mysqli_query($db, "
        CREATE TABLE IF NOT EXISTS ventas_linea (
            id INT AUTO_INCREMENT PRIMARY KEY,
            venta_id INT NOT NULL,
            producto_id INT NULL,
            nombre VARCHAR(160) NOT NULL,
            cantidad INT NOT NULL DEFAULT 1,
            precio_unit DECIMAL(10,2) NOT NULL,
            subtotal DECIMAL(10,2) NOT NULL,
            INDEX idx_venta (venta_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    mysqli_query($db, "DELETE FROM usuarios WHERE usuario IN ('cajero1','cliente1') OR rol = 'Vendedor'");

    $adminPass = mx_env('MX_ADMIN_PASSWORD', 'admin123') ?? 'admin123';
    $cajaPass = mx_env('MX_CAJA_PASSWORD', 'caja123') ?? 'caja123';
    mx_bootstrap_ensure_user($db, 'admin', $adminPass, 'Administrador', null, '');

    $cajeros = [
        ['cajero_smp', 1],
        ['cajero_comas', 2],
        ['cajero_carabayllo', 3],
    ];
    foreach ($cajeros as $c) {
        mx_bootstrap_ensure_user($db, $c[0], $cajaPass, 'Cajero', (int) $c[1], '');
    }

    mx_bootstrap_ensure_user($db, 'María Demo', '987654321', 'Cliente', null, '987654321');

    $legacy = mysqli_query($db, "SELECT id, password FROM usuarios WHERE usuario='admin' LIMIT 1");
    if ($legacy && ($u = mysqli_fetch_assoc($legacy))) {
        $pwd = (string) $u['password'];
        if ($pwd !== '' && strlen($pwd) < 60) {
            $hash = password_hash($pwd, PASSWORD_DEFAULT);
            $id = (int) $u['id'];
            mysqli_query($db, "UPDATE usuarios SET password='" . mysqli_real_escape_string($db, $hash) . "' WHERE id={$id}");
        }
    }

    $lc = mysqli_query($db, 'SELECT COUNT(*) AS c FROM locales');
    $lrow = $lc ? mysqli_fetch_assoc($lc) : ['c' => 0];
    if ((int) ($lrow['c'] ?? 0) === 0) {
        $sedes = [
            ['SMP', 'San Martín de Porres', 'San Martín de Porres'],
            ['COM', 'Comas', 'Comas'],
            ['CAR', 'Carabayllo', 'Carabayllo'],
        ];
        foreach ($sedes as $s) {
            mysqli_query($db, "INSERT INTO locales (codigo, nombre, distrito) VALUES (
                '" . mysqli_real_escape_string($db, $s[0]) . "',
                '" . mysqli_real_escape_string($db, $s[1]) . "',
                '" . mysqli_real_escape_string($db, $s[2]) . "'
            )");
        }
    }

    require_once __DIR__ . '/catalogo_seed.php';
    mx_catalog_sync_products($db);

    $sl = mysqli_query($db, 'SELECT COUNT(*) AS c FROM stock_local');
    $slrow = $sl ? mysqli_fetch_assoc($sl) : ['c' => 0];
    if ((int) ($slrow['c'] ?? 0) === 0) {
        $locRes = mysqli_query($db, 'SELECT id FROM locales ORDER BY id ASC');
        $locIds = [];
        if ($locRes) {
            while ($lr = mysqli_fetch_assoc($locRes)) {
                $locIds[] = (int) $lr['id'];
            }
        }
        if ($locIds === []) {
            $locIds = [1, 2, 3];
        }
        $prodRes = mysqli_query($db, 'SELECT id, stock FROM productos');
        if ($prodRes) {
            while ($pr = mysqli_fetch_assoc($prodRes)) {
                $pid = (int) $pr['id'];
                $base = max(0, (int) $pr['stock']);
                foreach ($locIds as $i => $lid) {
                    $qty = $base > 0 ? max(6, $base - ($i * 2)) : 18;
                    mysqli_query($db, "INSERT INTO stock_local (local_id, producto_id, stock) VALUES ({$lid}, {$pid}, {$qty})");
                }
            }
        }
    }

    if ((mx_env('MX_SEED_DEMO_DATA', '0') ?? '0') === '1') {
        $cc = mysqli_query($db, "SELECT COUNT(*) AS c FROM clientes");
        $crow = $cc ? mysqli_fetch_assoc($cc) : ['c' => 0];
        if ((int) ($crow['c'] ?? 0) === 0) {
            $rows = [
                ['María López', '5551020304', 'maria@mail.com', 'VIP', 'Comas', 'Av. Universitaria cdra. 18'],
                ['Corp. Delivery SA', '5559988776', 'ops@corp.com', 'B2B', 'San Martín de Porres', 'Zona industrial SMP'],
                ['Juan Pérez', '5554455667', 'juan@mail.com', 'Retail', 'Carabayllo', 'Panamericana Norte km 22'],
            ];
            foreach ($rows as $c) {
                mysqli_query($db, "INSERT INTO clientes (nombre, telefono, email, segmento, distrito, direccion_ref) VALUES (
                    '" . mysqli_real_escape_string($db, $c[0]) . "',
                    '" . mysqli_real_escape_string($db, $c[1]) . "',
                    '" . mysqli_real_escape_string($db, $c[2]) . "',
                    '" . mysqli_real_escape_string($db, $c[3]) . "',
                    '" . mysqli_real_escape_string($db, $c[4]) . "',
                    '" . mysqli_real_escape_string($db, $c[5]) . "'
                )");
            }
        }
    }

}

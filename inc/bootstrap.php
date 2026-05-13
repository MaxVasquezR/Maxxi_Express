<?php

declare(strict_types=1);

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

    $r = mysqli_query($db, "SELECT COUNT(*) AS c FROM usuarios");
    $row = $r ? mysqli_fetch_assoc($r) : ['c' => 1];
    if ((int) ($row['c'] ?? 0) === 0) {
        $p = password_hash('admin123', PASSWORD_DEFAULT);
        $pe = mysqli_real_escape_string($db, $p);
        mysqli_query($db, "INSERT INTO usuarios (usuario, password, rol) VALUES ('admin', '{$pe}', 'Administrador')");
    }

    $chk = mysqli_query($db, "SELECT id FROM usuarios WHERE usuario='cajero1' LIMIT 1");
    if ($chk && mysqli_num_rows($chk) === 0) {
        $p2 = password_hash('caja123', PASSWORD_DEFAULT);
        mysqli_query($db, "INSERT INTO usuarios (usuario, password, rol) VALUES ('cajero1', '" . mysqli_real_escape_string($db, $p2) . "', 'Cajero')");
    }

    mysqli_query($db, "DELETE FROM usuarios WHERE rol = 'Vendedor'");

    $cajeros = [
        ['cajero_smp', 'caja123', 1],
        ['cajero_comas', 'caja123', 2],
        ['cajero_carabayllo', 'caja123', 3],
    ];
    foreach ($cajeros as $c) {
        $chkC = mysqli_query($db, "SELECT id FROM usuarios WHERE usuario='" . mysqli_real_escape_string($db, $c[0]) . "' LIMIT 1");
        $hash = password_hash($c[1], PASSWORD_DEFAULT);
        $peC = mysqli_real_escape_string($db, $hash);
        if ($chkC && mysqli_num_rows($chkC) === 0) {
            mysqli_query($db, "INSERT INTO usuarios (usuario, password, rol, local_id) VALUES (
                '" . mysqli_real_escape_string($db, $c[0]) . "',
                '{$peC}',
                'Cajero',
                " . (int) $c[2] . '
            )');
        } else {
            mysqli_query($db, "UPDATE usuarios SET rol='Cajero', local_id=" . (int) $c[2] . " WHERE usuario='" . mysqli_real_escape_string($db, $c[0]) . "'");
        }
    }

    $chkLegacy = mysqli_query($db, "SELECT id FROM usuarios WHERE usuario='cajero1' LIMIT 1");
    if ($chkLegacy && mysqli_num_rows($chkLegacy) > 0) {
        mysqli_query($db, "UPDATE usuarios SET local_id=1 WHERE usuario='cajero1' AND rol='Cajero'");
    }

    $chkCli = mysqli_query($db, "SELECT id FROM usuarios WHERE usuario='cliente1' LIMIT 1");
    if ($chkCli && mysqli_num_rows($chkCli) === 0) {
        $pCli = password_hash('app123', PASSWORD_DEFAULT);
        mysqli_query($db, "INSERT INTO usuarios (usuario, password, rol, local_id, email, telefono, dni, whatsapp_promos) VALUES (
            'cliente1',
            '" . mysqli_real_escape_string($db, $pCli) . "',
            'Cliente',
            NULL,
            'demo@maxxi.local',
            '51900000000',
            '00000001',
            0
        )");
    } else {
        mysqli_query($db, "UPDATE usuarios SET email='demo@maxxi.local', telefono='51900000000', dni='00000001' WHERE usuario='cliente1' AND rol='Cliente' AND (email='' OR telefono='' OR dni='')");
    }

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

    $pc = mysqli_query($db, "SELECT COUNT(*) AS c FROM productos");
    $prow = $pc ? mysqli_fetch_assoc($pc) : ['c' => 0];
    if ((int) ($prow['c'] ?? 0) === 0) {
        $items = [
            ['Whisky premium 750ml', 189.90, 'Licores', 24, 0, ''],
            ['Ron añejo 1L', 95.00, 'Licores', 40, 0, ''],
            ['Vodka importado 700ml', 72.50, 'Licores', 18, 0, ''],
            ['Cerveza artesanal six', 14.90, 'Bebidas', 120, 0, ''],
            ['Hielo bolsa 2kg', 3.20, 'Bebidas', 150, 0, ''],
            ['Snack mix nocturno', 6.50, 'Snacks', 80, 0, ''],
            ['Vino tinto reserva', 48.00, 'Licores', 30, 0, ''],
            ['Combo Viernes Express', 129.90, 'Combos', 0, 1, 'Ron 1L + hielo 2kg + snack mix. Listo para el pregame.'],
            ['Combo Noche Licorera', 219.90, 'Combos', 0, 1, 'Whisky 750ml + vodka 700ml + cerveza six. Para picos de fin de semana.'],
            ['Combo Rider Delivery', 89.90, 'Combos', 0, 1, 'Cerveza six + snacks + hielo. Empaque rápido para app y rider.'],
        ];
        foreach ($items as $it) {
            $n = mysqli_real_escape_string($db, $it[0]);
            $det = mysqli_real_escape_string($db, $it[5]);
            mysqli_query($db, "INSERT INTO productos (nombre, precio, categoria, stock, es_combo, combo_detalle) VALUES (
                '{$n}', {$it[1]}, '" . mysqli_real_escape_string($db, $it[2]) . "', {$it[3]}, {$it[4]}, '{$det}'
            )");
        }
    } else {
        $comboChk = mysqli_query($db, 'SELECT COUNT(*) AS c FROM productos WHERE es_combo = 1');
        $comboRow = $comboChk ? mysqli_fetch_assoc($comboChk) : ['c' => 0];
        if ((int) ($comboRow['c'] ?? 0) === 0) {
            $combos = [
                ['Combo Viernes Express', 129.90, 'Ron 1L + hielo 2kg + snack mix. Listo para el pregame.'],
                ['Combo Noche Licorera', 219.90, 'Whisky 750ml + vodka 700ml + cerveza six. Para picos de fin de semana.'],
                ['Combo Rider Delivery', 89.90, 'Cerveza six + snacks + hielo. Empaque rápido para app y rider.'],
            ];
            foreach ($combos as $c) {
                $n = mysqli_real_escape_string($db, $c[0]);
                $det = mysqli_real_escape_string($db, $c[2]);
                mysqli_query($db, "INSERT INTO productos (nombre, precio, categoria, stock, es_combo, combo_detalle) VALUES (
                    '{$n}', {$c[1]}, 'Combos', 0, 1, '{$det}'
                )");
            }
        }
    }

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

    $vc = mysqli_query($db, "SELECT COUNT(*) AS c FROM ventas");
    $vrow = $vc ? mysqli_fetch_assoc($vc) : ['c' => 0];
    if ((int) ($vrow['c'] ?? 0) === 0) {
        for ($d = 0; $d < 14; $d++) {
            $canal = ['mostrador', 'delivery', 'app'][$d % 3];
            $total = 180 + ($d * 37) % 420 + ($d % 5) * 12;
            $u = $d % 4 === 0 ? 'cajero1' : 'admin';
            $localId = ($d % 3) + 1;
            $medio = ['efectivo', 'qr_yape', 'qr_plin'][$d % 3];
            $eta = $canal === 'mostrador' ? 0 : 24 + ($d % 4) * 3;
            mysqli_query($db, "INSERT INTO ventas (created_at, total, usuario, canal, local_id, medio_pago, eta_minutos, estado_pago) VALUES (
                DATE_SUB(NOW(), INTERVAL {$d} DAY) + INTERVAL ({$d}*3) MINUTE,
                {$total},
                '" . mysqli_real_escape_string($db, $u) . "',
                '" . mysqli_real_escape_string($db, $canal) . "',
                {$localId},
                '" . mysqli_real_escape_string($db, $medio) . "',
                {$eta},
                'confirmado'
            )");
            $vid = (int) mysqli_insert_id($db);
            if ($vid > 0) {
                $sub = round($total * 0.55, 2);
                $sub2 = round($total - $sub, 2);
                mysqli_query($db, "INSERT INTO ventas_linea (venta_id, producto_id, nombre, cantidad, precio_unit, subtotal) VALUES
                    ({$vid}, NULL, 'Mix licores & snacks', 1, {$sub}, {$sub}),
                    ({$vid}, NULL, 'Delivery / servicio', 1, {$sub2}, {$sub2})
                ");
            }
        }
    }

    $catalogMeta = [
        'Whisky premium 750ml' => ['7750010001', 'whisky'],
        'Ron añejo 1L' => ['7750010002', 'ron'],
        'Vodka importado 700ml' => ['7750010003', 'vodka'],
        'Cerveza artesanal six' => ['7750010004', 'cerveza'],
        'Hielo bolsa 2kg' => ['7750010005', 'hielo'],
        'Snack mix nocturno' => ['7750010006', 'snack'],
        'Vino tinto reserva' => ['7750010007', 'vino'],
        'Combo Viernes Express' => ['7750020001', 'combo-viernes'],
        'Combo Noche Licorera' => ['7750020002', 'combo-noche'],
        'Combo Rider Delivery' => ['7750020003', 'combo-rider'],
    ];
    $catRes = mysqli_query($db, 'SELECT id, nombre, codigo_barras, imagen_key FROM productos');
    if ($catRes) {
        while ($row = mysqli_fetch_assoc($catRes)) {
            $nombre = (string) $row['nombre'];
            if (!isset($catalogMeta[$nombre])) {
                continue;
            }
            $meta = $catalogMeta[$nombre];
            $id = (int) $row['id'];
            $bc = mysqli_real_escape_string($db, $meta[0]);
            $ik = mysqli_real_escape_string($db, $meta[1]);
            if (($row['codigo_barras'] ?? '') === '') {
                mysqli_query($db, "UPDATE productos SET codigo_barras='{$bc}' WHERE id={$id}");
            }
            if (($row['imagen_key'] ?? 'sku') === 'sku') {
                mysqli_query($db, "UPDATE productos SET imagen_key='{$ik}' WHERE id={$id}");
            }
        }
    }
}

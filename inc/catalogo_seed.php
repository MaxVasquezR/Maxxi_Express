<?php

declare(strict_types=1);

/**
 * Catálogo curado Maxxi Express — menos SKU, más coherencia visual (ilustraciones SVG).
 * Enfoque: licor, cerveza, vape y cigarro (margen tipo Tambo, más agresivo).
 *
 * @return list<array{0: string, 1: float, 2: string, 3: int, 4: string, 5: string, 6: string, 7: int, 8: string}>
 */
function mx_catalog_seed_items(): array
{
    return [
        // Cervezas Perú
        ['Cusqueña Dorada 310ml', 4.20, 'Cervezas', 280, '7751010001', 'cusquena-dorada', 'Lata dorada. La más pedida en delivery nocturno.', 0, ''],
        ['Cusqueña Negra 310ml', 4.50, 'Cervezas', 220, '7751010002', 'cusquena-negra', 'Lata oscura. Fuerte presencia en bodega express.', 0, ''],
        ['Pilsen Callao 330ml', 3.80, 'Cervezas', 320, '7751010003', 'pilsen-callao', 'Clásica limeña. Rotación diaria.', 0, ''],
        ['Cristal 630ml', 6.90, 'Cervezas', 180, '7751010004', 'cristal', 'Botella familiar para compartir.', 0, ''],
        ['Sixpack Cusqueña 310ml', 22.90, 'Cervezas', 90, '7751010010', 'sixpack-cusquena', 'Pack x6. Mejor precio por unidad.', 0, ''],
        ['Sixpack Pilsen 330ml', 19.90, 'Cervezas', 95, '7751010011', 'sixpack-pilsen', 'Pack x6 Pilsen. Fin de semana.', 0, ''],

        // Licores (margen alto)
        ['Pisco Queirolo Acholado 750ml', 32.90, 'Licores', 85, '7752010001', 'pisco-queirolo', 'Pisco peruano. Base de pisco sour en casa.', 0, ''],
        ['Ron Cartavio Black 750ml', 38.50, 'Licores', 70, '7752010003', 'ron-cartavio', 'Ron oscuro peruano. Top en licorería.', 0, ''],
        ['Vodka Absolut 750ml', 68.00, 'Licores', 48, '7752010005', 'vodka-absolut', 'Vodka premium para mezclas.', 0, ''],
        ['Whisky Johnnie Walker Red 750ml', 78.00, 'Licores', 42, '7752010006', 'whisky-jw-red', 'Blended escocés. Referencia en barra.', 0, ''],
        ['Fernet Branca 750ml', 42.00, 'Licores', 60, '7752010008', 'fernet', 'Amargo con hielo y cola.', 0, ''],
        ['Vino Casillero del Diablo 750ml', 38.00, 'Licores', 65, '7752010011', 'vino-casillero', 'Tinto reserva para cena.', 0, ''],

        // Vapes
        ['Vape desechable ELFBAR BC5000', 55.00, 'Vapes', 120, '7753010001', 'vape-elfbar', 'Alta rotación juvenil. Margen express.', 0, ''],
        ['Pods Vuse refil mentol 2u', 32.00, 'Vapes', 80, '7753010003', 'vape-vuse-pod', 'Repuesto mentol. Cliente recurrente.', 0, ''],

        // Cigarros
        ['Marlboro Box rojo 20', 18.50, 'Cigarros', 200, '7754010001', 'marlboro-rojo', 'Cajetilla líder en mostrador.', 0, ''],
        ['Marlboro Ice 20', 19.50, 'Cigarros', 160, '7754010002', 'marlboro-ice', 'Mentolado. Variante fresca.', 0, ''],

        // Energía y mixers
        ['Red Bull 250ml', 9.90, 'Energéticas', 200, '7755010001', 'red-bull', 'Mezclador #1 con licores.', 0, ''],
        ['Monster Energy 473ml', 8.50, 'Energéticas', 175, '7755010002', 'monster', 'Lata grande. Impulso nocturno.', 0, ''],
        ['Hielo bolsa 2kg', 3.20, 'Mixers', 300, '7755010005', 'hielo', 'Obligatorio en pedidos con licor.', 0, ''],
        ['Ginger Ale 1.5L', 7.90, 'Mixers', 90, '7755010004', 'ginger-ale', 'Mezclador whisky y pisco.', 0, ''],

        // Snacks
        ['Papas Lays 140g', 6.90, 'Snacks', 150, '7756010001', 'lays', 'Impulso en cola de pago.', 0, ''],
        ['Doritos Nacho 120g', 5.50, 'Snacks', 130, '7756010002', 'doritos', 'Combo natural con cerveza.', 0, ''],

        // Combos Maxxi
        ['Combo Chita Licor Express', 119.90, 'Combos', 0, '7757010001', 'combo-chita-licor', 'Pisco + hielo + ginger. Listo en minutos.', 1, 'Pisco Queirolo + hielo 2kg + Ginger Ale'],
        ['Combo Sixpack Nocturno', 49.90, 'Combos', 0, '7757010002', 'combo-sixpack-noche', 'Sixpack + snack. Viernes express.', 1, 'Sixpack Pilsen + Lays 140g'],
        ['Combo Vape + Energía', 59.90, 'Combos', 0, '7757010003', 'combo-vape-energy', 'Vape + Monster. Ticket juvenil.', 1, 'ELFBAR + Monster 473ml'],
        ['Combo Tambo Killer', 89.90, 'Combos', 0, '7757010004', 'combo-tambo-killer', 'Cerveza + energía + snack. Más surtido que conveniencia básica.', 1, 'Sixpack Cusqueña + 2× Red Bull + Doritos'],
    ];
}

function mx_catalog_seed_barcodes(): array
{
    $codes = [];
    foreach (mx_catalog_seed_items() as $item) {
        $codes[] = (string) $item[4];
    }

    return $codes;
}

function mx_catalog_sync_products(mysqli $db): void
{
    mx_db_add_column_if_missing($db, 'productos', 'imagen_url', 'VARCHAR(512) NOT NULL DEFAULT \'\'');

    $locIds = [];
    $locRes = mysqli_query($db, 'SELECT id FROM locales ORDER BY id ASC');
    if ($locRes) {
        while ($lr = mysqli_fetch_assoc($locRes)) {
            $locIds[] = (int) $lr['id'];
        }
    }
    if ($locIds === []) {
        $locIds = [1, 2, 3];
    }

    foreach (mx_catalog_seed_items() as $item) {
        $nombre = $item[0];
        $precio = (float) $item[1];
        $categoria = $item[2];
        $stock = (int) $item[3];
        $codigo = (string) $item[4];
        $imagenKey = (string) $item[5];
        $descripcion = (string) $item[6];
        $esCombo = (int) $item[7];
        $comboDetalle = (string) ($item[8] ?? '');
        $imagenUrl = '';

        $chk = mysqli_prepare($db, 'SELECT id FROM productos WHERE codigo_barras = ? LIMIT 1');
        mysqli_stmt_bind_param($chk, 's', $codigo);
        mysqli_stmt_execute($chk);
        $res = mysqli_stmt_get_result($chk);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($chk);

        if ($row !== null) {
            $pid = (int) $row['id'];
            foreach ($locIds as $i => $lid) {
                $chkSt = mysqli_query($db, "SELECT 1 FROM stock_local WHERE local_id={$lid} AND producto_id={$pid} LIMIT 1");
                if ($chkSt && mysqli_num_rows($chkSt) === 0) {
                    $qty = $stock > 0 ? max(6, $stock - ($i * 3)) : 24;
                    if ($esCombo === 1) {
                        $qty = max(12, 18 - $i * 2);
                    }
                    mysqli_query($db, "INSERT INTO stock_local (local_id, producto_id, stock) VALUES ({$lid}, {$pid}, {$qty})");
                }
            }
        } else {
            $stmt = mysqli_prepare(
                $db,
                'INSERT INTO productos (nombre, precio, categoria, stock, es_combo, combo_detalle, codigo_barras, imagen_key, imagen_url, descripcion)
                 VALUES (?,?,?,?,?,?,?,?,?,?)'
            );
            mysqli_stmt_bind_param(
                $stmt,
                'sdsiisssss',
                $nombre,
                $precio,
                $categoria,
                $stock,
                $esCombo,
                $comboDetalle,
                $codigo,
                $imagenKey,
                $imagenUrl,
                $descripcion
            );
            mysqli_stmt_execute($stmt);
            $pid = (int) mysqli_insert_id($db);
            mysqli_stmt_close($stmt);

            foreach ($locIds as $i => $lid) {
                $qty = $stock > 0 ? max(6, $stock - ($i * 3)) : 24;
                if ($esCombo === 1) {
                    $qty = max(12, 18 - $i * 2);
                }
                mysqli_query($db, "INSERT IGNORE INTO stock_local (local_id, producto_id, stock) VALUES ({$lid}, {$pid}, {$qty})");
            }
        }
    }
}

# Maxxi Express

Sistema operativo de **Maxxi Express**: POS, caja, inventario por sede, panel en vivo, reportes y app de pedidos (delivery). Pensado para usarse desde PC, laptop o celular.

**Marca:** Maxxi Express · *La tienda más rápida del mundo.*

## Enlace de operación

**Web:** https://maxxi-express.onrender.com

- Clientes / delivery: [/app.php](https://maxxi-express.onrender.com/app.php)
- Equipo (admin y cajeros): [/login.php](https://maxxi-express.onrender.com/login.php)

Si el enlace tarda en abrir, el servidor está despertando; reintente a los 30–60 segundos.

## Accesos iniciales

Cámbielos en **Equipo** apenas entren a producción.

| Rol | Entrada | Usuario | Clave |
| --- | --- | --- | --- |
| Administrador | Login → Equipo · sede | `admin` | `admin123` |
| Cajero SMP | Login → Equipo · sede | `cajero_smp` | `caja123` |
| Cajero Comas | Login → Equipo · sede | `cajero_comas` | `caja123` |
| Cajero Carabayllo | Login → Equipo · sede | `cajero_carabayllo` | `caja123` |
| Cliente delivery | App → Login | Nombre + celular (el celular es la clave) | Prueba: `María Demo` / `987654321` |

El equipo interno entra por `/login.php`. El cliente delivery arma el pedido en `/app.php` y se identifica al pagar.

## Horarios (Lima)

| Canal | Horario | Cierre |
| --- | --- | --- |
| Delivery / app | 11:00 – 23:00 | Miércoles sin atención |
| Tiendas (POS / caja) | 9:00 – 23:00 | Miércoles sin atención |

- **ETA al cliente:** tiempo máximo comprometido.
- **Pagos delivery:** Yape/Plin con confirmación. Mercado Pago si hay `MP_ACCESS_TOKEN`.

## Qué incluye

- Un administrador y un cajero por sede (SMP, Comas, Carabayllo).
- Delivery público: menú sin cuenta; registro con nombre + celular al confirmar.
- POS mostrador, delivery y app; caja; catálogo; clientes; reportes; panel en vivo.
- Interfaz responsive (móvil, tablet y laptop).

## Stack

PHP 8.1+ · MySQL / MariaDB · HTML/CSS responsive

## Publicar / actualizar

El código está en GitHub. El servicio en Render se actualiza al subir `main`.

[![Deploy to Render](https://render.com/images/deploy-to-render-button.svg)](https://render.com/deploy?repo=https://github.com/MaxVasquezR/Maxxi_Express)

Blueprint: `render.yaml` (Docker, disco MySQL, plan Starter para no perder ventas ni stock).

## Instalación local (opcional)

1. Copie el proyecto al servidor (`www` / `htdocs`).
2. Cree la base MySQL (por defecto `sistema`).
3. `copy .env.example .env` y complete host, usuario y clave.
4. Abra `/app.php` (delivery) o `/login.php` (equipo).

El primer acceso crea tablas, sedes, catálogo y usuarios iniciales.

## Licencia

MIT. Ver [LICENSE](LICENSE).

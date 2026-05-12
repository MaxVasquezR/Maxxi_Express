# Maxxi Express

Sistema web de operación para licorería con delivery: POS, caja, inventario por sede, panel en vivo, reportes y app de pedidos para clientes. Pensado como demo funcional para mostrar flujo de negocio en mostrador, delivery y canal app.

## Qué incluye

- Login por rol: Administrador, Cajero y Cliente (delivery).
- Tres sedes de ejemplo: San Martín de Porres, Comas y Carabayllo.
- POS con canales mostrador, delivery y app.
- Caja, catálogo, clientes, reportes y gestión de usuarios.
- Panel en vivo con señales del turno.
- App cliente para armar pedidos, elegir medio de pago y confirmar entrega.
- Bootstrap automático de tablas, datos demo y stock por local en el primer acceso.

## Stack

- PHP 8.1+
- MySQL / MariaDB
- HTML y CSS (sin framework frontend)

## Requisitos

- PHP 8.1 o superior con extensión `mysqli`
- MySQL o MariaDB
- Servidor web local (Laragon, XAMPP, WAMP o similar)

## Instalación local

1. Clona el repositorio en la carpeta pública de tu servidor, por ejemplo `www/Maxxi_Express` o `htdocs/Maxxi_Express`.
2. Crea la base de datos vacía en MySQL (por defecto `sistema`).
3. Copia el archivo de entorno:
   ```bash
   copy .env.example .env
   ```
   En Linux o macOS usa `cp .env.example .env`.
4. Edita `.env` con host, usuario, contraseña y nombre de base de datos.
5. Inicia Apache y MySQL.
6. Abre en el navegador la URL del proyecto, por ejemplo `http://localhost/Maxxi_Express/login.php`.

En el primer acceso el sistema crea tablas, usuarios demo, sedes, productos, clientes y ventas de ejemplo.

## Usuarios demo

| Rol | Usuario | Contraseña |
| --- | --- | --- |
| Administrador | `admin` | `admin123` |
| Cajero SMP | `cajero_smp` | `caja123` |
| Cajero Comas | `cajero_comas` | `caja123` |
| Cajero Carabayllo | `cajero_carabayllo` | `caja123` |
| Cliente app | `cliente1` | `app123` |

Usa el mismo rol en el formulario de login que corresponda a cada cuenta.

## Configuración

Variables en `.env`:

| Variable | Descripción | Valor por defecto |
| --- | --- | --- |
| `DB_HOST` | Host de MySQL | `localhost` |
| `DB_USER` | Usuario de MySQL | `root` |
| `DB_PASSWORD` | Contraseña de MySQL | vacío |
| `DB_NAME` | Base de datos | `sistema` |

No subas `.env` al repositorio. Solo comparte `.env.example`.

## Estructura principal

```text
Maxxi_Express/
├── app.php              # App delivery (cliente)
├── caja.php             # Caja y cierre de turno
├── clientes.php         # Clientes y segmentos
├── dashboard.php        # Panel en vivo
├── db.php               # Conexión MySQL
├── inc/                 # Bootstrap, layout, rutas y entorno
├── login.php            # Acceso
├── menu.php             # Inicio por rol
├── productos.php        # Catálogo e inventario
├── reportes.php         # Resumen operativo
├── usuarios.php         # Equipo y roles
├── validar.php          # Autenticación
└── ventas.php           # POS
```

## Publicar en GitHub

1. Crea un repositorio vacío en GitHub.
2. En la carpeta del proyecto:
   ```bash
   git init
   git add .
   git commit -m "Publicación inicial de Maxxi Express"
   git branch -M main
   git remote add origin https://github.com/TU_USUARIO/Maxxi_Express.git
   git push -u origin main
   ```
3. En el README del repositorio deja visibles la instalación local y los usuarios demo para que quien revise el código pueda levantar la demo sin adivinar credenciales.

GitHub no ejecuta PHP por sí solo. Para que una empresa vea el resultado en vivo necesitas hosting con PHP y MySQL, o indicar en el README que la demo se corre en local con los pasos anteriores.

## Seguridad

Este proyecto es una demo de portafolio. Las contraseñas de ejemplo son solo para desarrollo. En producción cambia credenciales, restringe accesos y revisa validación de entradas y permisos por rol.

## Licencia

MIT. Ver [LICENSE](LICENSE).

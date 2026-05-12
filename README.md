# Maxxi Express

Minimuestra operativa para preventa: POS, caja, inventario por sede, panel en vivo, reportes y app de pedidos para clientes. La empresa puede simular un día de operación en mostrador, delivery y canal app sin instalar software.

## Demo comercial

- **Objetivo:** validar el flujo de negocio antes del desarrollo completo.
- **Alcance:** minimuestra funcional con datos de ejemplo; no es la versión final del producto.
- **Acceso recomendado:** abrir la demo en vivo desde PC o celular (ver sección Render más abajo). Este repositorio documenta el código y los accesos de prueba.

### Recorrido sugerido (10–15 min)

1. **Administrador** (`admin` / `admin123`): panel en vivo, reportes, catálogo, clientes y equipo.
2. **Cajero** (`cajero_smp` / `caja123`, rol Cajero): cobro en mostrador y revisión de caja.
3. **Cliente** (`cliente1` / `app123`, rol Cliente): pedido delivery desde la app.

En el login elige el **mismo rol** que corresponde a cada cuenta.

## Qué incluye

- Login por rol: Administrador, Cajero y Cliente (delivery).
- Tres sedes de ejemplo: San Martín de Porres, Comas y Carabayllo.
- POS con canales mostrador, delivery y app.
- Caja, catálogo, clientes, reportes y gestión de usuarios.
- Panel en vivo con señales del turno.
- App cliente para armar pedidos, elegir medio de pago y confirmar entrega.
- Bootstrap automático de tablas, datos demo y stock por local en el primer acceso.

## Usuarios demo

| Rol | Usuario | Contraseña |
| --- | --- | --- |
| Administrador | `admin` | `admin123` |
| Cajero SMP | `cajero_smp` | `caja123` |
| Cajero Comas | `cajero_comas` | `caja123` |
| Cajero Carabayllo | `cajero_carabayllo` | `caja123` |
| Cliente app | `cliente1` | `app123` |

## Stack

- PHP 8.1+
- MySQL / MariaDB
- HTML y CSS (sin framework frontend)

## Publicar en GitHub

1. Crea un repositorio vacío en GitHub (sin README inicial si ya tienes uno local).
2. En la carpeta del proyecto:
   ```bash
   git remote add origin https://github.com/TU_USUARIO/Maxxi_Express.git
   git push -u origin main
   ```
3. Revisa en GitHub que el README muestre el recorrido de demo y los usuarios de prueba.
4. No subas `.env` ni credenciales reales; solo `.env.example`.

GitHub publica el código y la documentación. **No ejecuta PHP:** la prueba en navegador requiere la demo en Render (siguiente sección) o una instalación local.

## Demo en vivo (Render)

La URL pública para la preventa se despliega en Render con el `Dockerfile` y `render.yaml` del repositorio. Tras el despliegue, sustituye `TU_URL_RENDER` en este README por la URL real del servicio.

**Enlace demo:** `https://TU_URL_RENDER`

### Desplegar en Render

1. Sube este repositorio a GitHub.
2. En [Render](https://render.com), crea un **Blueprint** o un **Web Service** conectado al repo.
3. Usa **Docker** y el `render.yaml` incluido (o el `Dockerfile` directamente).
4. Deja las variables de entorno del blueprint; la base demo viaja en el mismo contenedor.
5. Cuando el deploy termine en verde, abre `/login.php` y prueba los tres roles.

En plan gratuito el servicio puede tardar en arrancar tras inactividad; el primer acceso puede demorar unos segundos.

## Instalación local (opcional)

1. Clona el repositorio en la carpeta pública del servidor (`www`, `htdocs`, etc.).
2. Crea la base de datos vacía en MySQL (por defecto `sistema`).
3. Copia el entorno: `copy .env.example .env` (Windows) o `cp .env.example .env` (Linux/macOS).
4. Edita `.env` con host, usuario, contraseña y nombre de base de datos.
5. Inicia Apache y MySQL y abre `http://localhost/Maxxi_Express/login.php`.

En el primer acceso el sistema crea tablas, usuarios demo, sedes, productos, clientes y ventas de ejemplo.

### Variables en `.env`

| Variable | Descripción | Valor por defecto |
| --- | --- | --- |
| `DB_HOST` | Host de MySQL | `localhost` |
| `DB_USER` | Usuario de MySQL | `root` |
| `DB_PASSWORD` | Contraseña de MySQL | vacío |
| `DB_NAME` | Base de datos | `sistema` |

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

## Seguridad

Demo de preventa: las contraseñas visibles son solo para evaluación. En producción hay que cambiarlas, restringir accesos y revisar permisos por rol.

## Licencia

MIT. Ver [LICENSE](LICENSE).

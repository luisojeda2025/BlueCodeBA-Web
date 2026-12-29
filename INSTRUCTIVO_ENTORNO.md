# Instructivo de Preparación del Entorno — Blue Code BA Web

Guía paso a paso para preparar el entorno local o de servidor y ejecutar **BlueCodeBA_Web** (aplicación web MVC en PHP puro, sin dependencias externas de Composer ni Node.js).

---

## 1. Requisitos del Sistema

- **PHP 8.0 o superior** (recomendado PHP 8.2 / 8.3 / 8.4).
  - Extensiones necesarias habilitadas en `php.ini`:
    - `pdo`
    - `pdo_sqlite` (si usás SQLite para desarrollo rápido)
    - `pdo_mysql` (si usás MySQL / MariaDB)
    - `mbstring`, `openssl`, `fileinfo`
- **Base de datos** (elegir una opción):
  - **Opción A — SQLite** (incluida con PHP `pdo_sqlite`, sin instalar motor adicional).
  - **Opción B — MySQL 8.0+ o MariaDB 10.1+**.
- **Servidor Web** (elegir una opción):
  - **Servidor embebido de PHP** (ideal para desarrollo local).
  - **Apache** con `mod_rewrite` y `mod_headers` habilitados (ej. XAMPP, Laragon, WAMP o Apache en Linux).
- **Git** (opcional, si clonás el repositorio).

---

## 2. Instalación rápida de PHP y base de datos

### En Windows
Elegí **una** de estas alternativas:
1. **Laragon** (recomendado) o **XAMPP**: incluyen PHP 8+, Apache y MySQL/MariaDB listos para usar.
2. **PHP CLI standalone**: descargá PHP 8+ (Thread Safe o Non-Thread Safe) desde [windows.php.net](https://windows.php.net/download/), descomprimilo (por ejemplo en `C:\php`) y agregá esa carpeta a la variable de entorno `PATH`.
   - Copiá `php.ini-development` a `php.ini` y descomentá (quitá el `;` inicial) las líneas:
     ```ini
     extension=pdo_sqlite
     extension=pdo_mysql
     extension=mbstring
     extension=openssl
     extension=fileinfo
     ```

### En Linux (Ubuntu / Debian)
```bash
sudo apt update
sudo apt install -y php php-cli php-sqlite3 php-mysql php-mbstring php-xml
```

### Verificación en terminal
Ejecutá en PowerShell, CMD o bash:
```bash
php -v
php -m
```
Confirmá que `php` responda con versión 8.x y que aparezcan `PDO` y `pdo_sqlite` (o `pdo_mysql`).

---

## 3. Configuración del Proyecto (`.env`)

1. Ubicate en la carpeta raíz del proyecto (`BlueCodeBA_Web`).
2. Si no existe el archivo `.env`, crealo copiando `.env.example`:
   - **PowerShell:**
     ```powershell
     Copy-Item .env.example .env
     ```
   - **Linux / macOS / Git Bash:**
     ```bash
     cp .env.example .env
     ```
3. Editá `.env` según el motor de base de datos que vayas a usar:

### Opción A: Usando SQLite (más rápido para entorno local)
Asegurate de incluir `DB_DRIVER=sqlite`:
```env
APP_NAME="Blue Code BA"
APP_ENV=development
APP_URL=http://localhost:8080
APP_VERSION=v1.0.15
APP_COPYRIGHT_YEAR=2027
APP_SECRET=cambia_esto_por_una_clave_aleatoria_segura

DB_DRIVER=sqlite
```

### Opción B: Usando MySQL / MariaDB
Dejá `DB_DRIVER=mysql` (o sin definir, ya que es el valor por defecto) y configurá tus credenciales:
```env
DB_DRIVER=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=bluecodeba_web
DB_USERNAME=root
DB_PASSWORD=
```

> **Nota:** Las variables de pasarelas de pago (`MP_ACCESS_TOKEN`, `MP_PUBLIC_KEY`, `NARANJAX_*`) y seguridad (`WATCHDOG_*`) pueden quedar con sus valores por defecto para pruebas locales.

---

## 4. Inicialización de la Base de Datos

Ejecutá **uno** de los siguientes scripts desde la raíz del proyecto:

### Opción A: Inicializar SQLite
```bash
php database/install_sqlite.php
```
Esto crea `storage/bluecodeba_web.sqlite`, genera todas las tablas, carga los datos iniciales (productos, clientes, SEO, módulos) y genera los archivos de demostración en `storage/demos/`.

### Opción B: Inicializar MySQL / MariaDB
Asegurate de que el servicio de MySQL/MariaDB esté corriendo y ejecutá:
```bash
php database/install.php
```
> **Importante:** `database/install.php` utiliza por defecto host `127.0.0.1`, usuario `root` y contraseña vacía. Si tu MySQL usa otro usuario o contraseña, actualizá esas variables en `database/install.php` antes de ejecutarlo (o importá `database/schema.sql` y `database/seed.sql` manualmente).

---

## 5. Permisos de Escritura (Linux / Servidores)

Si ejecutás en Linux o en un servidor Apache/Nginx, asegurate de que el servidor web tenga permisos de escritura sobre `storage/`:
```bash
chmod -R 775 storage/
```

---

## 6. Ejecutar la Web

### Método 1: Servidor embebido de PHP (recomendado para desarrollo)
Desde la raíz del proyecto (`BlueCodeBA_Web`), ejecutá:
```bash
php -S localhost:8080 -t public
```
Luego abrí en tu navegador:
- **Sitio público:** [http://localhost:8080](http://localhost:8080)
- **Panel administrativo:** [http://localhost:8080/admin/login](http://localhost:8080/admin/login)
- **Acceso / Registro de clientes:** [http://localhost:8080/ingresar](http://localhost:8080/ingresar)

### Método 2: Apache (XAMPP / Laragon / Producción)
1. Configurá el **DocumentRoot** del VirtualHost apuntando directamente a la carpeta `public/` (no a la raíz del proyecto), por ejemplo:
   ```apache
   DocumentRoot "C:/ruta/a/BlueCodeBA_Web/public"
   <Directory "C:/ruta/a/BlueCodeBA_Web/public">
       AllowOverride All
       Require all granted
   </Directory>
   ```
2. Verificá que `mod_rewrite` y `mod_headers` estén activos en Apache para que funcione `public/.htaccess`.

---

## 7. Credenciales de Acceso Inicial (Admin)

Ambos instaladores (`install.php` e `install_sqlite.php`) crean el usuario Super Admin inicial:
- **URL:** `/admin/login`
- **Email:** `admin@bluecodeba.com`
- **Contraseña:** `BlueCodeBA@2027!`

> Cambiá esta contraseña inmediatamente si desplegás el sitio en un entorno público o de producción.

---

## 8. Solución de Problemas Frecuentes

| Problema | Causa probable | Solución |
| :--- | :--- | :--- |
| `php` no se reconoce como comando | PHP no está en el `PATH` del sistema | Agregá la ruta de PHP (ej. `C:\xampp\php` o `C:\php`) al `PATH` y reiniciá la terminal. |
| Error `could not find driver` | Extensión `pdo_sqlite` o `pdo_mysql` desactivada | Habilitá la extensión correspondiente en `php.ini` y reiniciá el servidor. |
| Error 404 en rutas como `/productos` o `/admin/login` | Se abrió la carpeta raíz en lugar de `public/`, o falta `mod_rewrite` | Usá `-t public` en el servidor PHP o configurá el `DocumentRoot` de Apache en `public/` con `AllowOverride All`. |
| Error al escribir logs, uploads o SQLite | Falta de permisos en `storage/` | Otorgá permisos de escritura a `storage/` y sus subcarpetas. |

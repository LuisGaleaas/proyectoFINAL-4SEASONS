# Proyecto Integrador 4Seasons (Laravel)
# Proyecto Integrador 4Seasons (Laravel)

Sistema integrador financiero y contable de **4Seasons (Sucursal Usulután)**, desarrollado en Laravel 12 con PostgreSQL. Incluye el módulo de **Contabilidad** (partidas, cuentas T y estados financieros) y el de **Ingeniería Económica** (alternativas de inversión, tablero de evaluación, reemplazo y vida económica).

**Universidad de El Salvador**  
Facultad Multidisciplinaria Oriental  
Ingeniería de Sistemas Informáticos

## Integrantes del proyecto

Luis Manuel Galeas Rosales — GR23030  
Carlos Alejandro Barrientos Lapa — BL23012  
Juan Anderson Granados Alvarez — GA22021  
Jairo Alexander Argueta Alvarenga — AA23027  
Jasson Amílcar Sánchez Pérez — SP23001

---

## 1. Requisitos previos

| Herramienta | Detalle |
|---|---|
| **Docker** | Docker Desktop (Windows / macOS) o Docker Engine (Linux) con Docker Compose v2 |
| **Git** | Para clonar el repositorio o descargarlo en ZIP |
| **Internet** | Necesario la primera vez para descargar imágenes y dependencias |
| **Espacio libre** | Aproximadamente 3 GB |
| **Puertos libres** | `8084` (aplicación), `5173` (Vite), `5436` (PostgreSQL) y `8088` (pgAdmin) |

No necesitas instalar PHP, Composer, Node.js ni PostgreSQL en tu computadora: todo se ejecuta dentro de los contenedores de Docker.

> **Windows:** se recomienda utilizar WSL 2 con Ubuntu para trabajar con Docker y mejorar el rendimiento del entorno de desarrollo.

> **Nota sobre los puertos:** los puertos indicados corresponden a la configuración predeterminada del proyecto. Si alguno está ocupado en tu computadora, puedes modificar únicamente el puerto del lado izquierdo en `compose.yaml`, conservando el puerto interno del contenedor.
>
> Por ejemplo, si el puerto 5173 está ocupado:
>
> ```yaml
> - "127.0.0.1:5174:5173"
> ```
>
> En este caso, `5174` es el puerto de tu computadora y `5173` es el puerto interno del contenedor.

---

## 2. Instalación y configuración de WSL 2 (Windows)

WSL 2 permite ejecutar una distribución Linux dentro de Windows. Se recomienda utilizar Ubuntu para trabajar con Docker.

### Paso 1. Abrir PowerShell como administrador

Busca PowerShell en el menú Inicio, haz clic derecho y selecciona **Ejecutar como administrador**.

### Paso 2. Instalar WSL

Ejecuta:

```powershell
wsl --install
```

Este comando instala WSL y una distribución Linux predeterminada, normalmente Ubuntu.

Si Windows solicita reiniciar el equipo, hazlo.

### Paso 3. Configurar Ubuntu

Abre Ubuntu desde el menú Inicio.

La primera vez solicitará crear:

- Un nombre de usuario para Linux.
- Una contraseña para Linux.

Estos datos son independientes de las credenciales de Windows.

### Paso 4. Comprobar la instalación

Dentro de PowerShell ejecuta:

```powershell
wsl --status
```

Para comprobar las distribuciones instaladas:

```powershell
wsl -l -v
```

La distribución Ubuntu debe utilizar la versión 2 de WSL.

Si aparece utilizando la versión 1, puedes cambiarla con:

```powershell
wsl --set-version Ubuntu 2
```

### Paso 5. Ingresar a WSL

Puedes ingresar a Ubuntu de dos maneras:

- Abrir Ubuntu desde el menú Inicio.
- Abrir PowerShell o CMD y ejecutar:

```powershell
wsl
```

### Paso 6. Configurar Docker Desktop

Instala y abre Docker Desktop.

En su configuración:

1. Ingresa a **Settings**.
2. Selecciona **General** y activa la opción *Use the WSL 2 based engine*.
3. Entra a **Resources → WSL Integration**.
4. Activa la integración con Ubuntu.
5. Selecciona **Apply & Restart**.

Después de estos pasos, Docker podrá utilizarse desde la terminal Ubuntu.

Para comprobarlo, ejecuta dentro de Ubuntu:

```bash
docker --version
docker compose version
```

---

## 3. Obtener el proyecto

Abre Ubuntu (WSL) y clona el repositorio:

```bash
git clone https://github.com/LuisGaleaas/proyectoFINAL-4SEASONS.git
cd proyectoFINAL-4SEASONS
```

También puedes descargar el proyecto como ZIP desde GitHub y descomprimirlo.

Todos los comandos siguientes se ejecutan desde la carpeta raíz del proyecto, donde se encuentra `compose.yaml`.

### Estructura principal

```text
proyectoFINAL-4SEASONS/
├── compose.yaml
├── docker/
│   ├── apache/
│   ├── php/
│   └── Dockerfile
└── www/
    └── 4seasons-app/
        └── Aplicación Laravel
```

---

## 4. Instalación paso a paso con Docker

### Paso 1. Iniciar los contenedores

Desde la raíz del proyecto ejecuta:

```bash
docker compose up -d --build
```

Este comando construye las imágenes necesarias e inicia los servicios definidos en `compose.yaml`.

La primera ejecución puede tardar varios minutos porque Docker debe descargar las imágenes e instalar las dependencias.

En Linux, antes de construir los contenedores, ejecuta estos comandos para configurar los permisos de los archivos:

```bash
export HOST_UID=$(id -u) HOST_GID=$(id -g)
```

Para revisar el estado de los contenedores:

```bash
docker compose ps
```

Para consultar los registros del servidor Laravel:

```bash
docker compose logs -f servidor
```

Puedes salir de los registros con `Ctrl + C` sin detener los contenedores.

El contenedor `servidor` ejecuta `composer install` automáticamente al iniciar.

### Paso 2. Configurar el archivo .env

Copia el archivo de configuración de ejemplo:

```bash
cp www/4seasons-app/.env.example www/4seasons-app/.env
```

Abre `www/4seasons-app/.env` y configura los siguientes valores para PostgreSQL:

```env
APP_NAME=4Seasons
APP_URL=http://4seasons-app.localhost:8084

DB_CONNECTION=pgsql
DB_HOST=db
DB_PORT=5432
DB_DATABASE=postgres
DB_USERNAME=postgres
DB_PASSWORD=root123
```

**Importante:** `DB_HOST` debe coincidir con el nombre del servicio de PostgreSQL definido en `compose.yaml`. Dentro de Docker no se debe utilizar `127.0.0.1` para conectarse a otro contenedor.

### Paso 3. Preparar Laravel

Ejecuta los siguientes comandos desde la raíz del proyecto.

**1. Generar la clave de la aplicación:**

```bash
docker compose exec -u www-data -w /var/www/html/4seasons-app servidor php artisan key:generate
```

**2. Crear las tablas y cargar los datos iniciales:**

```bash
docker compose exec -u www-data -w /var/www/html/4seasons-app servidor php artisan migrate --seed
```

**3. Crear el enlace público para los archivos de evidencias:**

```bash
docker compose exec -u www-data -w /var/www/html/4seasons-app servidor php artisan storage:link
```

**4. Instalar las dependencias de JavaScript:**

```bash
docker compose exec -u www-data -w /var/www/html/4seasons-app servidor npm install
```

**5. Compilar los estilos y scripts:**

```bash
docker compose exec -u www-data -w /var/www/html/4seasons-app servidor npm run build
```

### Paso 4. Acceder al sistema

Una vez completados los pasos anteriores, abre el navegador y entra a:

**http://4seasons-app.localhost:8084**

Si el navegador no resuelve esa dirección, puedes probar con `http://localhost:8084` o revisar la configuración de hosts del sistema.

---

## 5. Usuarios de prueba

Los siguientes usuarios se crean mediante los seeders de la aplicación.

| Rol | Correo | Contraseña | Acceso principal |
|---|---|---|---|
| Administrador | `admin@4seasons.com` | `admin123` | Panel general, contabilidad e ingeniería económica |
| Contador | `contador@4seasons.com` | `contable123` | Módulo de Contabilidad |
| Economista | `economista@4seasons.com` | `economia123` | Tablero de evaluación, reemplazo y vida económica, alternativas de inversión |

> Estas credenciales son para pruebas y desarrollo. No deben utilizarse en un entorno de producción sin cambiar las contraseñas.

---

## 6. Servicios y acceso a la base de datos

| Servicio | Dirección | Credenciales |
|---|---|---|
| Aplicación Laravel | http://4seasons-app.localhost:8084 | Usuarios de prueba |
| pgAdmin | http://localhost:8088 | `admin@example.com` / `admin123` |
| PostgreSQL desde el equipo | `localhost:5436` | Usuario `postgres`, contraseña `root123`, base `postgres` |

Los servicios se ejecutan dentro de Docker.

Para conectarse desde pgAdmin al servidor PostgreSQL, utiliza:

```text
Host: db
Port: 5432
Database: postgres
Username: postgres
Password: root123
```

El host `db` corresponde al nombre del servicio PostgreSQL dentro de la red de Docker.

---

## 7. Comandos útiles de Docker

Ejecuta estos comandos desde la raíz del proyecto:

**Iniciar los servicios:**

```bash
docker compose up -d
```

**Detener los servicios:**

```bash
docker compose down
```

**Ver los contenedores activos:**

```bash
docker compose ps
```

**Consultar los registros del servidor:**

```bash
docker compose logs -f servidor
```

**Limpiar la caché de configuración de Laravel:**

```bash
docker compose exec -u www-data -w /var/www/html/4seasons-app servidor php artisan config:clear
```

> **Advertencia:** `php artisan migrate:fresh --seed` elimina todas las tablas y vuelve a crearlas. No lo ejecutes si ya existen datos que necesitas conservar.
>
> De igual manera, `docker compose down -v` elimina los volúmenes de Docker, lo que puede provocar la pérdida de los datos de PostgreSQL.

---

## 8. Solución de problemas

| Problema | Solución |
|---|---|
| La página no abre | Verifica que los contenedores estén activos con `docker compose ps` |
| Error `Vite manifest not found` | Ejecuta `npm install` y `npm run build` dentro del contenedor |
| Error de `APP_KEY` | Ejecuta `php artisan key:generate` |
| Error de conexión con PostgreSQL | Comprueba `DB_HOST`, las credenciales y que el contenedor de PostgreSQL esté activo |
| Error `Class not found` | Comprueba que Composer haya instalado correctamente las dependencias |
| Error `port is already allocated` | Otro programa utiliza el puerto. Revisa los puertos definidos en `compose.yaml` y cambia únicamente el puerto del lado izquierdo |
| Las evidencias no abren | Ejecuta `php artisan storage:link` y comprueba la configuración de `APP_URL` |
| El Economista recibe un error 403 en el panel administrativo | El panel `/admin` es exclusivo del rol Administrador |

---

## 9. Instalación sin Docker (opcional)

También es posible ejecutar el proyecto sin Docker, pero será necesario instalar previamente:

- PHP 8.4 y sus extensiones necesarias.
- Composer 2.
- Node.js 24.x.
- PostgreSQL 17.

Desde la raíz del repositorio:

```bash
cd www/4seasons-app
composer install
```

Configura el archivo `.env` con tus datos locales de PostgreSQL. En este caso, el host de la base de datos será `127.0.0.1` y el puerto dependerá de tu instalación local.

Después ejecuta:

```bash
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm install
npm run build
php artisan serve
```

La aplicación estará disponible en:

**http://127.0.0.1:8000**

---

## 10. Tecnologías utilizadas

- **Backend:** PHP 8.4.27 y Laravel 12.
- **Base de datos:** PostgreSQL 17.
- **Servidor web:** Apache.
- **Frontend:** Blade, JavaScript y Tailwind CSS 4.
- **Herramientas de compilación:** Vite y Node.js 24.x.
- **Gestor de dependencias PHP:** Composer 2.
- **Contenedores:** Docker y Docker Compose.

---

**Proyecto Integrador 4Seasons**  

# 4Seasons - Sistema de Gestión (Laravel)

## 1. Descripción del proyecto

Sistema integrador financiero y contable de **4Seasons (Sucursal Usulután)**, desarrollado en Laravel 12 con PostgreSQL. Incluye el módulo de **Contabilidad** (partidas, cuentas T y estados financieros) y el de **Ingeniería Económica** (alternativas de inversión, tablero de evaluación, reemplazo y vida económica).

### Integrantes

- Luis Manuel Galeas Rosales — GR23030
- Carlos Alejandro Barrientos Lapa — BL23012
- Juan Anderson Granados Alvarez — GA22021
- Jairo Alexander Argueta Alvarenga — AA23027
- Jasson Amílcar Sánchez Pérez — SP23001

## 2. Requisitos previos

- Windows 10/11 (si se utiliza Windows).
- Docker Desktop.
- Git.
- WSL 2 y Ubuntu (si se utiliza Windows).
- Conexión a Internet para descargar las imágenes y dependencias.

Puertos utilizados por el proyecto (deben estar libres antes de iniciar):

| Servicio | Puerto en el equipo |
|---|---:|
| Laravel / Apache | 8084 |
| Vite | 5173 |
| PostgreSQL | 5436 |
| pgAdmin | 8088 |

Si alguno de estos puertos está ocupado, consulta la sección [10. Solución de problemas](#10-solución-de-problemas).

## 3. Configuración de WSL 2 en Windows

Si se utiliza Windows, se necesita WSL 2 para ejecutar el entorno Linux.

Abre **PowerShell como administrador** y ejecuta:

```powershell
wsl --install
```

Si deseas instalar Ubuntu directamente:

```powershell
wsl --install -d Ubuntu
```

Cuando termine la instalación, abre **Ubuntu** desde el menú Inicio. En el primer inicio, espera la configuración y crea un nombre de usuario y una contraseña para Linux. Al escribir la contraseña, los caracteres no se mostrarán en pantalla; esto es normal.

Verifica la instalación desde PowerShell:

```powershell
wsl --status
wsl -l -v
```

La distribución Ubuntu debe utilizar WSL 2.

En Docker Desktop, habilita la integración con Ubuntu desde:

**Settings → Resources → WSL Integration**

Activa la distribución Ubuntu y aplica los cambios.

## 4. Obtener el proyecto

> **Importante para usuarios de Windows:** clona el proyecto dentro del sistema de archivos de Linux (por ejemplo, en `~`), no en `/mnt/c/...`. Trabajar desde el sistema de archivos de Linux evita problemas frecuentes de rendimiento y permisos con Docker.

Desde la terminal de Ubuntu, ejecuta:

```bash
cd ~
git clone https://github.com/LuisGaleaas/proyectoFINAL-4SEASONS.git
cd proyectoFINAL-4SEASONS
```

Los siguientes comandos deben ejecutarse desde la carpeta raíz `proyectoFINAL-4SEASONS`.

## 5. Instalación y ejecución con Docker

### 5.1. Iniciar los contenedores

Desde la carpeta raíz del proyecto, ejecuta:

```bash
docker compose up -d --build
```

Este comando construye la imagen del servidor e inicia los tres servicios definidos en Docker Compose: `servidor`, `db` y `pgadmin`.

Comprueba el estado de los contenedores:

```bash
docker compose ps
```

### 5.2. Esperar la instalación de dependencias PHP

En el primer inicio, si todavía no existe `vendor/autoload.php`, el contenedor `servidor` ejecuta automáticamente `composer install`. Este proceso puede tardar varios minutos.

Para observar el proceso, ejecuta:

```bash
docker compose logs -f servidor
```

Espera a que termine la instalación de dependencias y Apache inicie. Después presiona `Ctrl + C` para dejar de mostrar los registros. Esto **no detiene** los contenedores.

### 5.3. Crear la base de datos de la aplicación

El servicio PostgreSQL está configurado para crear inicialmente una base de datos llamada `postgres`. La base de datos que utiliza Laravel, `db_4seasons`, debe crearse manualmente.

Ejecuta:

```bash
docker compose exec db psql -U postgres -c "CREATE DATABASE db_4seasons;"
```

Este comando se ejecuta una sola vez por cada volumen de PostgreSQL nuevo. Si aparece un mensaje indicando que `db_4seasons` ya existe, no la crees de nuevo y continúa con el siguiente paso.

### 5.4. Crear y configurar el archivo .env

El repositorio incluye el archivo `.env.example`, pero no incluye el archivo `.env` local. Desde la raíz del proyecto, crea una copia:

```bash
cp www/4seasons-app/.env.example www/4seasons-app/.env
```

Abre `www/4seasons-app/.env` y configura estos valores. Asegúrate de reemplazar la configuración SQLite que viene como predeterminada:

```env
APP_URL=http://4seasons-app.localhost:8084

DB_CONNECTION=pgsql
DB_HOST=db
DB_PORT=5432
DB_DATABASE=db_4seasons
DB_USERNAME=postgres
DB_PASSWORD=root123
```

Guarda los cambios. El archivo `.env` es de configuración local y no debe subirse al repositorio.

### 5.5. Preparar Laravel

Desde la raíz del proyecto, ingresa al contenedor directamente en la carpeta de Laravel:

```bash
docker compose exec -w /var/www/html/4seasons-app servidor bash
```

Dentro del contenedor, ejecuta los siguientes comandos en orden:

```bash
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm install
npm run build
```

Cuando todos los comandos terminen correctamente, sal del contenedor:

```bash
exit
```

| Comando | Función |
|---|---|
| `php artisan key:generate` | Genera la llave de cifrado de Laravel (`APP_KEY`). |
| `php artisan migrate --seed` | Crea las tablas de la base de datos e inserta los datos iniciales. La base `db_4seasons` debe existir previamente. |
| `php artisan storage:link` | Crea el enlace público al almacenamiento de archivos. |
| `npm install` | Instala las dependencias del frontend. |
| `npm run build` | Compila los recursos del frontend para su uso en la aplicación. |

### 5.6. Abrir el sistema

Abre en el navegador:

**http://4seasons-app.localhost:8084**

Inicia sesión con uno de los usuarios de prueba indicados en la sección 6.

> `http://localhost:8084` muestra el índice de proyectos configurado en Apache; para entrar directamente a 4Seasons utiliza `http://4seasons-app.localhost:8084`.

## 6. Usuarios de prueba

El sistema cuenta con los siguientes usuarios para realizar pruebas:

| Rol | Correo electrónico | Contraseña |
|---|---|---|
| Administrador | admin@4seasons.com | admin123 |
| Contador | contador@4seasons.com | contable123 |
| Economista | economista@4seasons.com | economia123 |

Se recomienda probar cada rol para verificar el acceso a su módulo correspondiente (Contabilidad o Ingeniería Económica).

## 7. Servicios y acceso a la base de datos

Una vez iniciados los contenedores, los servicios se pueden consultar desde el navegador:

| Servicio | Dirección |
|---|---|
| Sistema 4Seasons | http://4seasons-app.localhost:8084 |
| Índice de proyectos de Apache | http://localhost:8084 |
| pgAdmin | http://localhost:8088 |

### Acceso a pgAdmin

- URL: http://localhost:8088
- Correo: `admin@example.com`
- Contraseña: `admin123`

### Conexión a PostgreSQL

Para conectarse desde una herramienta externa instalada en la computadora:

| Parámetro | Valor |
|---|---|
| Motor | PostgreSQL |
| Host | `localhost` |
| Puerto | `5436` |
| Base de datos | `db_4seasons` |
| Usuario | `postgres` |
| Contraseña | `root123` |

Dentro de la red de Docker, Laravel se conecta al servicio usando el host `db` y el puerto interno `5432`.

## 8. Tecnologías utilizadas

- **Laravel 12:** framework para el desarrollo del sistema.
- **PHP 8.4:** lenguaje de programación del backend.
- **PostgreSQL 17:** sistema gestor de bases de datos.
- **Apache:** servidor web.
- **Docker y Docker Compose:** herramientas para configurar y ejecutar el entorno.
- **Node.js 24:** entorno para ejecutar las herramientas del frontend.
- **Vite:** herramienta para compilar los recursos del frontend.
- **Tailwind CSS:** framework de estilos.

# Proyecto Integrador 4Seasons (Laravel)
# 4Seasons - Sistema de Gestión

## 1. Descripción del proyecto
Sistema integrador financiero y contable de **4Seasons (Sucursal Usulután)**, desarrollado en Laravel 12 con PostgreSQL. Incluye el módulo de **Contabilidad** (partidas, cuentas T y estados financieros) y el de **Ingeniería Económica** (alternativas de inversión, tablero de evaluación, reemplazo y vida económica).

### Integrantes

- Luis Manuel Galeas Rosales — GR23030
- Carlos Alejandro Barrientos Lapa — BL23012
- Juan Anderson Granados Alvarez — GA22021
- Jairo Alexander Argueta Alvarenga — AA23027
- Jasson Amílcar Sánchez Pérez — SP23001

## 2. Requisitos previos

Para ejecutar el proyecto se necesita:

- Docker Desktop.
- Git.
- WSL 2 y Ubuntu (en Windows).
- Conexión a Internet para descargar las imágenes y dependencias.

Los puertos utilizados por el proyecto son:

| Servicio | Puerto |
|---|---:|
| Laravel / Apache | 8084 |
| Vite | 5173 |
| PostgreSQL | 5436 |
| pgAdmin | 8088 |

## 3. Configuración de WSL 2 en Windows

Si se utiliza Windows, se debe contar con WSL 2 para ejecutar el entorno Linux.

Desde PowerShell como administrador:

```powershell
wsl --install
```

Después de instalar Ubuntu, verificar la versión de WSL:

```powershell
wsl --status
wsl -l -v
```

La distribución Ubuntu debe utilizar WSL 2.

En Docker Desktop, habilitar la integración con Ubuntu desde:

**Settings → Resources → WSL Integration**

## 4. Obtener el proyecto

Clonar el repositorio:

```bash
git clone https://github.com/LuisGaleaas/proyectoFINAL-4SEASONS.git
```

Ingresar a la carpeta del proyecto:

```bash
cd proyectoFINAL-4SEASONS
```

## 5. Instalación y ejecución con Docker

### 5.1. Configurar la base de datos

Antes de iniciar los contenedores, verificar que en el archivo `compose.yaml`, dentro del servicio `db`, se encuentre esta configuración:

```yaml
environment:
  POSTGRES_USER: postgres
  POSTGRES_PASSWORD: root123
  POSTGRES_DB: db_4seasons
```

La variable `POSTGRES_DB` establece el nombre de la base de datos que PostgreSQL creará automáticamente cuando inicialice por primera vez su volumen de almacenamiento.

### 5.2. Iniciar los contenedores

Desde la carpeta principal del proyecto, ejecutar:

```bash
docker compose up -d --build
```

Este comando construye la imagen del servidor e inicia los servicios definidos en Docker Compose.

Para comprobar que los contenedores están ejecutándose:

```bash
docker compose ps
```

### 5.3. Configurar el archivo .env

Dentro del proyecto Laravel, configurar los datos de conexión a PostgreSQL:

```env
DB_CONNECTION=pgsql
DB_HOST=db
DB_PORT=5432
DB_DATABASE=db_4seasons
DB_USERNAME=postgres
DB_PASSWORD=root123
```

El archivo `.env` debe mantenerse local y no subirse al repositorio.

### 5.4. Preparar Laravel

Ingresar al contenedor del servidor:

```bash
docker compose exec servidor bash
```

Ejecutar las migraciones y los seeders:

```bash
php artisan migrate --seed
```

Este comando crea las tablas mediante las migraciones e inserta los datos iniciales mediante los seeders. La base de datos ya debe existir antes de ejecutar este comando.

Generar el enlace de almacenamiento:

```bash
php artisan storage:link
```

Compilar los recursos del frontend:

```bash
npm install
npm run build
```

Salir del contenedor:

```bash
exit
```

## 6. Usuarios de prueba

El sistema cuenta con los siguientes usuarios para realizar pruebas:

| Rol | Correo electrónico | Contraseña |
|---|---|---|
| Administrador | admin@4seasons.com | admin123 |
| Contador | contador@4seasons.com | contable123 |
| Economista | economista@4seasons.com | economia123 |

## 7. Servicios y acceso a la base de datos

Una vez iniciados los contenedores, los servicios se pueden consultar desde el navegador:

| Servicio | Dirección |
|---|---|
| Sistema 4Seasons | http://localhost:8084 |
| pgAdmin | http://localhost:8088 |

### Conexión a PostgreSQL

Los datos de conexión utilizados por Laravel son:

| Parámetro | Valor |
|---|---|
| Motor | PostgreSQL |
| Host dentro de Docker | db |
| Puerto interno | 5432 |
| Base de datos | db_4seasons |
| Usuario | postgres |
| Contraseña | root123 |

Para conectarse desde una herramienta externa instalada en la computadora, utilizar `localhost` como host y el puerto `5436`.

## 8. Comandos útiles de Docker

Ver los contenedores activos:

```bash
docker compose ps
```

Consultar los registros de los servicios:

```bash
docker compose logs
```

Consultar los registros del servidor:

```bash
docker compose logs servidor
```

Detener los servicios:

```bash
docker compose down
```

Iniciar nuevamente los servicios:

```bash
docker compose up -d
```

## 9. Tecnologías utilizadas

- **Laravel 12:** framework para el desarrollo del sistema.
- **PHP 8.4:** lenguaje de programación del backend.
- **PostgreSQL 17:** sistema gestor de bases de datos.
- **Apache:** servidor web.
- **Docker y Docker Compose:** herramientas para configurar y ejecutar el entorno.
- **Node.js 24:** entorno para ejecutar las herramientas del frontend.
- **Vite:** herramienta para compilar los recursos del frontend.
- **Tailwind CSS:** framework de estilos.

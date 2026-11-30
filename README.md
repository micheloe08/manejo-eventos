# manejo-eventos

Sistema de registro a eventos de las estaciones de Grupo Promomedios GPM.

- Registro público por evento, con búsqueda por celular y folio de acceso.
- Panel de administración (Filament) para eventos, estaciones, patrocinadores, boletos, usuarios e importación histórica.

Stack: Laravel 12, Inertia 2, React 19, Filament 4.

## Desarrollo

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm run dev
```

Pruebas: `php artisan test --testsuite=Feature,Unit` y `vendor/bin/pest tests/QA`.

## Despliegue

Ver [docs/despliegue.md](docs/despliegue.md).

Código propietario de Grupo Promomedios GPM. Todos los derechos reservados.

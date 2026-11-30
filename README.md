# valtum

Monorepo de Valtum (mismo esquema de carpetas que en servidor):

- `backend/` — API Laravel
- `frontend/` — web Angular

## Desarrollo local

### Backend

```bash
cd backend
composer install
cp .env.valtum.example .env
php artisan key:generate
php artisan serve
```

### Frontend

```bash
cd frontend
npm install
npm start
```

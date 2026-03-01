# AI Model Builder

AI-powered website builder platform with workflow automation, code generation, and live preview.

## Features

- **AI Code Generation** - Generate HTML/CSS/JS, React, Vue, Laravel code via Ollama/Llamafile
- **Workflow Engine** - 5 pre-built workflows: Full Site Build, Component Library, API Backend, Landing Page, CI/CD
- **Dashboard** - Real-time project stats, activity timeline, system info
- **Code Runner** - Execute JavaScript, PHP, and Laravel commands in sandbox
- **Project Management** - Create, browse, and download projects
- **Live Preview** - Responsive preview with desktop/tablet/mobile breakpoints
- **Version Control** - Built-in Git integration
- **Dark Theme SPA** - Modern Bootstrap 5 frontend

## Tech Stack

- **Backend**: Laravel 11 (PHP 8.2+), SQLite
- **Frontend**: Bootstrap 5.3, Font Awesome 6.4 (Single-page app)
- **AI**: Ollama (codellama) / Llamafile for local code generation
- **Process**: Symfony Process for sandboxed code execution

## Setup

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan serve --port=8000
```

Then open http://localhost:8000 in your browser.

## API Endpoints

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | /api/health | Health check |
| GET | /api/dashboard/stats | Dashboard statistics |
| GET | /api/dashboard/system | System info |
| GET | /api/dashboard/activity | Recent activity |
| GET | /api/projects | List projects |
| POST | /api/projects | Create project |
| POST | /api/builder/generate | Generate code with AI |
| GET | /api/builder/templates | Code templates |
| GET | /api/workflows/templates | Workflow templates |
| POST | /api/workflows/execute | Run a workflow |
| POST | /api/execute/javascript | Execute JavaScript |
| POST | /api/execute/php | Execute PHP |
| GET | /api/free/status | Free API status |

## Struktur Project

```
ai.model web/
├── backend/          # API Laravel
├── frontend/         # UI React
└── docs/            # Dokumentasi
```

## Fitur Utama

1. **AI Code Generator** - Generate template berdasarkan requirement
2. **Framework Detection** - Detect & manage framework versions
3. **Automated Scaffolding** - Auto setup project structure
4. **Free API** - Akses gratis tanpa rate limit penting
5. **Version Manager** - Auto handle dependencies
6. **Preview Live** - Real-time preview hasil

## Setup Cepat

### Backend (Laravel)
```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

### Frontend (React)
```bash
cd frontend
npm install
npm start
```

## API Documentation

Lihat `/docs/API.md` untuk detail lengkap

## Free AI APIs yang digunakan

- OpenRouter (free tier)
- Hugging Face (free tier)
- Together AI (free tier gratis)
```

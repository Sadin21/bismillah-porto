# AI Portfolio MVP

This is an AI-powered portfolio project using an API-first monolith architecture.

## Architecture

The project consists of two main parts:
- **Backend (Laravel 12):** REST API for data, AI processing, and RAG. Located in the root directory.
- **Frontend (React 19 + Vite 6 + Tailwind 4):** Single Page Application for the user interface. Located in the `frontend/` directory.

For detailed architecture, see [docs/architecture.md](docs/architecture.md).
For folder structure, see [folder_structure.md](folder_structure.md).

## Getting Started

### Prerequisites
- PHP 8.2+
- Composer
- Bun 1.2+

### Running the Backend

1. Install dependencies:
   ```bash
   composer install
   ```
2. Set up your `.env` file from `.env.example`.
3. Start the Laravel development server:
   ```bash
   php artisan serve
   ```

### Running the Frontend

1. Navigate to the `frontend/` directory:
   ```bash
   cd frontend
   ```
2. Install dependencies using Bun:
   ```bash
   bun install
   ```
3. Start the Vite development server:
   ```bash
   bun run dev
   ```

## Development

The frontend is built with React 19 and uses standard ESLint and Prettier configurations.
To format and lint code:
```bash
cd frontend
bun run format
bun run lint
```

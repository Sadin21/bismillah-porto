# Architecture

This project adopts an API-first monolith structure.

## Backend (Laravel)
The backend is a Laravel application serving REST API endpoints. It is responsible for AI orchestration, database management, and business logic.
It explicitly does not use Blade views for the frontend application.

## Frontend (React + Vite + Bun)
The frontend is completely decoupled, residing in the `frontend/` folder. It is a React 19 SPA (Single Page Application) built with Vite and Tailwind CSS v4, and using Bun as the package manager.
It communicates with the Laravel backend via standard REST APIs.

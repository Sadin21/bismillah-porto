# Folder Structure

For a clean, maintainable API-First monolith, here is the folder structure we are using to keep the React frontend completely decoupled from Laravel's Backend.

```text
bismillah-portooooo/
├── app/
│   ├── DTO/
│   ├── Services/
│   │   ├── AI/
│   │   ├── Chat/
│   │   ├── Embedding/
│   │   ├── Knowledge/
│   │   ├── Prompt/
│   │   └── Vector/
│   └── ...
│
├── routes/
│   ├── api.php
│   └── web.php
│
├── knowledge/
│   ├── about/
│   ├── projects/
│   ├── experience/
│   ├── skills/
│   └── faq/
│
├── frontend/
│   ├── src/
│   │   ├── assets/
│   │   ├── components/
│   │   ├── pages/
│   │   ├── layouts/
│   │   ├── hooks/
│   │   ├── services/
│   │   ├── lib/
│   │   ├── utils/
│   │   ├── types/
│   │   ├── App.tsx
│   │   └── main.tsx
│   ├── .env
│   ├── package.json
│   └── vite.config.ts
│
├── docs/
│   └── architecture.md
├── storage/
├── tests/
└── README.md
```

## Key Principles
- **Backend Independence**: Laravel (`app/`, `routes/`, `database/`) focuses entirely on serving JSON API endpoints and processing AI tasks.
- **Frontend Independence**: The `frontend/` directory is treated as a separate Single Page Application (SPA). It uses its own tooling (Bun, Vite, React, Tailwind).
- **Communication**: The frontend fetches data from the backend strictly via API calls using the base URL defined in `frontend/.env`.

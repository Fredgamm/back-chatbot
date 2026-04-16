# Chatbot IA — Backend Laravel

Backend Laravel pour chatbot IA WordPress. Plateforme conversationnelle métier avec RAG (Retrieval-Augmented Generation).

## Stack technique

- **Laravel 11** — framework backend
- **PostgreSQL + pgvector** — base de données relationnelle + recherche vectorielle
- **Redis** — cache, sessions, queues
- **OpenAI API** — GPT-4o (chat) + text-embedding-3-small (embeddings)
- **Laravel Sanctum** — authentification API admin
- **Laravel Queues** — traitement asynchrone (scan, embedding, analytics)

## Architecture

```
app/
├── Core/              # Composants transverses (AI, Retrieval, Orchestration, Memory)
├── Domains/           # Logique métier par domaine
│   ├── Bot/           # Gestion des bots
│   ├── Site/          # Sites WordPress connectés
│   ├── Knowledge/     # Base de connaissance (documents, chunks, embeddings)
│   ├── Conversation/  # Sessions de conversation
│   ├── Message/       # Messages échangés
│   ├── Rule/          # Règles métier
│   ├── Intent/        # Classification des intentions
│   ├── Action/        # Actions déclenchables
│   ├── Lead/          # Capture commerciale
│   ├── Analytics/     # Statistiques
│   ├── User/          # Utilisateurs admin
│   └── Integration/   # Services externes
├── Http/              # Controllers, Requests, Resources, Middleware
├── Jobs/              # Traitements asynchrones
├── Events/            # Événements applicatifs
├── Listeners/         # Réactions aux événements
└── Support/           # Utilitaires (Chunking, PromptBuilding, ContentCleaning)
```

## Cycle de vie d'un message

```
Widget → POST /api/v1/widget/conversations/{uuid}/messages
    → MessageController::send()
    → MessageOrchestrator::handle()
        1. Charger contexte (bot, site, conversation)
        2. Détecter intention
        3. Charger règles métier
        4. Recherche sémantique (RAG) via KnowledgeRetriever
        5. Construire prompt système (SystemPromptBuilder)
        6. Appel OpenAI (AIClient)
        7. Post-traitement
        8. Dispatcher actions si nécessaire
        9. Persister messages + métadonnées IA
    → MessageResource → JSON
```

## Installation

```bash
# 1. Cloner et installer les dépendances
composer install

# 2. Configurer l'environnement
cp .env.example .env
php artisan key:generate

# 3. Configurer la base de données (PostgreSQL requis avec pgvector)
php artisan migrate

# 4. Démarrer les workers de queue
php artisan queue:work redis --queue=default,embeddings

# 5. Démarrer le serveur
php artisan serve
```

## API Endpoints principaux

### Widget (Public API)
| Méthode | Route | Description |
|---------|-------|-------------|
| GET | `/api/v1/widget/bots/{uuid}` | Config du bot |
| POST | `/api/v1/widget/conversations` | Démarrer une conversation |
| POST | `/api/v1/widget/conversations/{uuid}/messages` | Envoyer un message |
| GET | `/api/v1/widget/conversations/{uuid}/messages` | Historique |
| POST | `/api/v1/widget/conversations/{uuid}/lead` | Capturer un lead |

### Admin API (auth Sanctum requis)
| Méthode | Route | Description |
|---------|-------|-------------|
| GET/POST | `/api/v1/admin/bots` | CRUD bots |
| GET/POST | `/api/v1/admin/sites` | CRUD sites WordPress |
| POST | `/api/v1/admin/sites/{id}/scan` | Lancer un scan |
| GET/POST | `/api/v1/admin/knowledge/documents` | Base de connaissance |
| GET/POST | `/api/v1/admin/rules` | Règles métier |
| GET | `/api/v1/admin/analytics/overview` | Dashboard analytics |
| GET | `/api/v1/admin/leads` | Leads capturés |

## Queues

| Queue | Jobs |
|-------|------|
| `default` | ScanSiteJob, ChunkDocumentJob |
| `embeddings` | GenerateEmbeddingJob |

## Variables d'environnement clés

```env
OPENAI_API_KEY=sk-...
OPENAI_DEFAULT_MODEL=gpt-4o
OPENAI_EMBEDDING_MODEL=text-embedding-3-small

DB_CONNECTION=pgsql
DB_DATABASE=chatbot_ia

QUEUE_CONNECTION=redis
CACHE_STORE=redis
```

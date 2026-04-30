# React + TypeScript + Vite

This template provides a minimal setup to get React working in Vite with HMR and some ESLint rules.

Currently, two official plugins are available:

- [@vitejs/plugin-react](https://github.com/vitejs/vite-plugin-react/blob/main/packages/plugin-react) uses [Oxc](https://oxc.rs)
- [@vitejs/plugin-react-swc](https://github.com/vitejs/vite-plugin-react/blob/main/packages/plugin-react-swc) uses [SWC](https://swc.rs/)

## React Compiler

The React Compiler is enabled on this template. See [this documentation](https://react.dev/learn/react-compiler) for more information.

Note: This will impact Vite dev & build performances.

## Expanding the ESLint configuration

If you are developing a production application, we recommend updating the configuration to enable type-aware lint rules:

```js
export default defineConfig([
  globalIgnores(['dist']),
  {
    files: ['**/*.{ts,tsx}'],
    extends: [
      // Other configs...

      // Remove tseslint.configs.recommended and replace with this
      tseslint.configs.recommendedTypeChecked,
      // Alternatively, use this for stricter rules
      tseslint.configs.strictTypeChecked,
      // Optionally, add this for stylistic rules
      tseslint.configs.stylisticTypeChecked,

      // Other configs...
    ],
    languageOptions: {
      parserOptions: {
        project: ['./tsconfig.node.json', './tsconfig.app.json'],
        tsconfigRootDir: import.meta.dirname,
      },
      // other options...
    },
  },
])
```

You can also install [eslint-plugin-react-x](https://github.com/Rel1cx/eslint-react/tree/main/packages/plugins/eslint-plugin-react-x) and [eslint-plugin-react-dom](https://github.com/Rel1cx/eslint-react/tree/main/packages/plugins/eslint-plugin-react-dom) for React-specific lint rules:

```js
// eslint.config.js
import reactX from 'eslint-plugin-react-x'
import reactDom from 'eslint-plugin-react-dom'

export default defineConfig([
  globalIgnores(['dist']),
  {
    files: ['**/*.{ts,tsx}'],
    extends: [
      // Other configs...
      // Enable lint rules for React
      reactX.configs['recommended-typescript'],
      // Enable lint rules for React DOM
      reactDom.configs.recommended,
    ],
    languageOptions: {
      parserOptions: {
        project: ['./tsconfig.node.json', './tsconfig.app.json'],
        tsconfigRootDir: import.meta.dirname,
      },
      // other options...
    },
  },
])
```

```
frontend/
├── index.html                          # [Fredo] Point d'entrée HTML
├── package.json                        # [Fredo] Dépendances et scripts
├── vite.config.ts                      # [Fredo] Configuration Vite
├── tsconfig.json                       # [Fredo] Configuration TypeScript
├── tailwind.config.js                  # [Fredo] Configuration Tailwind
├── .env                                # [Fredo] Variables d'environnement
│
└── src/
    ├──mocks/
        ├── index.ts              # Export centralisé
        ├── auth.mock.ts          # Authentification + multi-tenancy
        ├── bots.mock.ts          # Gestion des bots
        ├── sites.mock.ts         # Gestion des sites WordPress
        ├── knowledge.mock.ts     # Base de connaissance
        ├── conversations.mock.ts # Conversations
        ├── leads.mock.ts         # Leads
        ├── analytics.mock.ts     # Analytics
        └── data/
            └── fixtures.ts       # Données de test
    ├── main.tsx                        # [Juliano] Entry point React
    ├── App.tsx                         # [Juliano] Routes principales
    ├── vite-env.d.ts                   # [Fredo] Types Vite
    │
    ├── app/
    │   ├── layouts/
    │   │   ├── RootLayout.tsx          # [Juliano] Layout principal avec sidebar
    │   │   ├── AuthLayout.tsx          # [Juliano] Layout pour auth
    │   │   └── components/
    │   │       ├── Sidebar.tsx         # [Juliano] Navigation latérale
    │   │       ├── Header.tsx          # [Juliano] Barre de navigation haute
    │   │       └── MobileNav.tsx       # [Juliano] Navigation mobile
    │   │
    │   ├── routes/
    │   │   ├── auth/                   # [Juliano] Pages d'authentification
    │   │   │   ├── Login.tsx           # Connexion utilisateur
    │   │   │   ├── Register.tsx        # Inscription utilisateur
    │   │   │   ├── ForgotPassword.tsx  # Mot de passe oublié
    │   │   │   └── ResetPassword.tsx   # Réinitialisation mot de passe
    │   │   │
    │   │   ├── dashboard/              # [Juliano] Tableau de bord
    │   │   │   └── DashboardHome.tsx   # Page d'accueil avec KPIs
    │   │   │
    │   │   ├── bots/                   # [Juliano] Gestion des bots
    │   │   │   ├── BotsList.tsx        # Liste des bots (CRUD)
    │   │   │   ├── BotForm.tsx         # Formulaire création/édition
    │   │   │   ├── BotDetail.tsx       # Détail d'un bot
    │   │   │   └── components/
    │   │   │       ├── BotCard.tsx     # Carte d'affichage d'un bot
    │   │   │       └── BotStatusBadge.tsx # Badge de statut
    │   │   │
    │   │   ├── sites/                  # [Juliano] Gestion des sites
    │   │   │   ├── SitesList.tsx       # Liste des sites WordPress
    │   │   │   ├── SiteForm.tsx        # Formulaire site
    │   │   │   └── components/
    │   │   │       └── SiteCard.tsx    # Carte d'affichage site
    │   │   │
    │   │   ├── knowledge/              # [Juliano] Base de connaissance
    │   │   │   ├── KnowledgeBase.tsx   # Page principale
    │   │   │   ├── DocumentUpload.tsx  # Upload de documents
    │   │   │   ├── DocumentList.tsx    # Liste des documents
    │   │   │   └── components/
    │   │   │       └── DocumentRow.tsx # Ligne document
    │   │   │
    │   │   ├── conversations/          # [Juliano] Conversations
    │   │   │   ├── ConversationsList.tsx   # Liste conversations
    │   │   │   ├── ConversationDetail.tsx  # Détail conversation
    │   │   │   └── components/
    │   │   │       ├── MessageBubble.tsx       # Bulle de message
    │   │   │       └── ConversationFilters.tsx # Filtres
    │   │   │
    │   │   ├── leads/                  # [Juliano] Gestion leads
    │   │   │   ├── LeadsList.tsx       # Liste des leads
    │   │   │   ├── LeadDetail.tsx      # Détail lead
    │   │   │   └── components/
    │   │   │       ├── LeadTable.tsx   # Tableau leads
    │   │   │       └── LeadExportButton.tsx # Export CSV
    │   │   │
    │   │   ├── analytics/              # [Juliano] Analytics
    │   │   │   ├── AnalyticsDashboard.tsx   # Dashboard graphiques
    │   │   │   └── components/
    │   │   │       ├── UsageChart.tsx       # Graphique usage IA
    │   │   │       ├── LeadsChart.tsx       # Graphique leads
    │   │   │       ├── ConversationsChart.tsx # Graphique conversations
    │   │   │       └── KPICard.tsx          # Carte KPI
    │   │   │
    │   │   └── settings/               # [Juliano] Paramètres
    │   │       ├── ProfileSettings.tsx # Profil utilisateur
    │   │       ├── ApiKeys.tsx         # Gestion clés API
    │   │       └── Billing.tsx         # Facturation
    │   │
    │   └── store/                      # [Juliano] État global Zustand
    │       ├── authStore.ts            # État authentification
    │       ├── botStore.ts             # État bots
    │       └── uiStore.ts              # État UI (sidebar, modals)
    │
    ├── shared/
    │   ├── api/                        # [Haingo] Communication API
    │   │   ├── client.ts               # Instance Axios + intercepteurs
    │   │   ├── auth.ts                 # Endpoints auth
    │   │   ├── bots.ts                 # Endpoints bots
    │   │   ├── sites.ts                # Endpoints sites
    │   │   ├── knowledge.ts            # Endpoints knowledge
    │   │   ├── conversations.ts        # Endpoints conversations
    │   │   ├── leads.ts                # Endpoints leads
    │   │   └── analytics.ts            # Endpoints analytics
    │   │
    │   ├── types/                      # [Fredo + Haingo] Contrats API
    │   │   ├── auth.types.ts           # Types authentification
    │   │   ├── bot.types.ts            # Types bots
    │   │   ├── site.types.ts           # Types sites
    │   │   ├── knowledge.types.ts      # Types knowledge
    │   │   ├── conversation.types.ts   # Types conversations
    │   │   ├── lead.types.ts           # Types leads
    │   │   ├── analytics.types.ts      # Types analytics
    │   │   └── api.types.ts            # Types génériques API
    │   │
    │   ├── hooks/                      # [Juliano] Hooks personnalisés
    │   │   ├── useAuth.ts              # Hook authentification
    │   │   ├── useBots.ts              # Hook bots (React Query)
    │   │   ├── useSites.ts             # Hook sites
    │   │   ├── useKnowledge.ts         # Hook knowledge
    │   │   ├── useConversations.ts     # Hook conversations
    │   │   ├── useLeads.ts             # Hook leads
    │   │   ├── useAnalytics.ts         # Hook analytics
    │   │   └── useDebounce.ts          # Hook debounce (recherche)
    │   │
    │   ├── ui/                         # [Juliano] Composants UI réutilisables
    │   │   ├── Button.tsx              # Bouton générique
    │   │   ├── Input.tsx               # Champ de saisie
    │   │   ├── Card.tsx                # Carte conteneur
    │   │   ├── Modal.tsx               # Modale dialog
    │   │   ├── Table.tsx               # Tableau de données
    │   │   ├── Spinner.tsx             # Indicateur chargement
    │   │   ├── Toast.tsx               # Notification toast
    │   │   ├── Tabs.tsx                # Onglets
    │   │   ├── Select.tsx              # Liste déroulante
    │   │   ├── Badge.tsx               # Badge statut
    │   │   └── index.ts                # Export centralisé
    │   │
    │   └── utils/                      # [Fredo] Utilitaires
    │       ├── formatDate.ts           # Formatage dates
    │       ├── formatNumber.ts         # Formatage nombres
    │       ├── truncateText.ts         # Troncature texte
    │       ├── validateEmail.ts        # Validation email
    │       └── errorHandler.ts         # Gestion erreurs
    │
    └── styles/
        └── globals.css                 # [Juliano] Styles globaux Tailwind

```
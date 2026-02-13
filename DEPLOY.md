# Déploiement sur Vercel

Ce projet est conçu pour être déployé en deux parties sur Vercel : le Frontend (React) et le Backend (Laravel).

## 1. Préparation

Assurez-vous d'avoir poussé votre code sur GitHub :
`https://github.com/Telmaftorres/kontfeel-calculator`

## 2. Déploiement du Backend (Laravel)

1. Allez sur [Vercel](https://vercel.com) et cliquez sur **Add New... > Project**.
2. Importez le repository `kontfeel-calculator`.
3. Configurez le projet :
   - **Framework Preset** : Sélectionnez **Other**.
   - **Root Directory** : Laissez `.` (racine).
   - **Environment Variables** : Ajoutez les variables suivantes (indispensables) :
     - `APP_KEY` : (Copiez celle de votre `.env` local, ex: `base64:...`)
     - `database` variables : **CRITIQUE : Vercel n'héberge PAS de base de données.**
       - ⚠️ Votre base de données locale (localhost/127.0.0.1) **NE MARCHERA PAS**.
       - Vous devez créer une base de données MySQL ou PostgreSQL hébergée en ligne.
       - **Options recommandées (Gratuites/Pas chères)** :
         - **MySQL** : [PlanetScale](https://planetscale.com/), [Aiven](https://aiven.io/), ou un VPS (DigitalOcean/Hetzner).
         - **PostgreSQL** : [Supabase](https://supabase.com/), [Neon](https://neon.tech/), [Railway](https://railway.app/).
       - Une fois la base créée chez un hébergeur, remplissez les variables :
         - `DB_HOST` (ex: `aws.connect.psdb.cloud`)
         - `DB_PORT`
         - `DB_DATABASE`
         - `DB_USERNAME`
         - `DB_PASSWORD`
         - `DB_CONNECTION` : `mysql` (ou `pgsql` selon votre base)
4. Cliquez sur **Deploy**.
5. Une fois déployé, notez l'URL du backend (ex: `https://kontfeel-calculator-backend.vercel.app`).

## 3. Déploiement du Frontend (React)

1. Retournez sur le tableau de bord Vercel et créez un **Nouveau Projet**.
2. Importez le *même* repository `kontfeel-calculator`.
3. Configurez le projet :
   - **Project Name** : `kontfeel-calculator-frontend` (ou autre).
   - **Framework Preset** : **Vite**.
   - **Root Directory** : Cliquez sur **Edit** et sélectionnez le dossier `frontend`.
   - **Environment Variables** :
     - `VITE_API_URL` : L'URL de votre backend déployé à l'étape 2 (ex: `https://kontfeel-calculator-backend.vercel.app/api/v1`). **Attention : ajoutez `/api/v1` à la fin.**
4. Cliquez sur **Deploy**.

## 4. Finalisation (CORS)

Pour que le frontend puisse parler au backend, vous devez configurer les CORS.

Ajoutez cette variable d'environnement sur le projet **Backend (Laravel)** :
- `CORS_ALLOWED_ORIGINS` : L'URL de votre frontend (sans slash à la fin).
  - Ex: `https://kontfeel-calculator-frontend.vercel.app`

---
**Note :** Le backend sur Vercel utilise le runtime `vercel-php`. C'est une solution "Serverless". Pour une production critique avec des tâches de fond (queues, cron), un hébergement classique (VPS, Laravel Forge) est recommandé.

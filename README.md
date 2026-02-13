# Calculateur de devis – Kontfeel

## Présentation générale

Ce projet est une application web développée avec Laravel (PHP) dont l'objectif est de fournir un calculateur de devis métier pour des produits de type PLV / supports imprimés.

L'application permet :

- La gestion d'une base de données produits (catégories, matières, impressions, options, accessoires, templates…)
- La création d'un devis étape par étape avec **sauvegarde automatique en BDD**
- Le calcul détaillé des coûts de production (impression, découpe, façonnage)
- La **reprise de brouillons** là où l'utilisateur s'est arrêté
- La consultation d'un historique de commandes

Le projet est structuré comme une application Laravel classique, avec une forte logique métier côté front (JavaScript) pour les calculs.

## Technologies utilisées

- **Backend** : Laravel (PHP)
- **Frontend** : Blade, JavaScript natif
- **Base de données** : PostgreSQL (local)
- **CSS** : Tailwind CSS
- **Build frontend** : Vite
- **HTTP Client** : Axios

## Arborescence globale du projet
```
/app
/bootstrap
/config
/database
/public
/resources
/routes
/storage
/tests
/vendor

.editorconfig
.env
.env.example
.gitattributes
.gitignore
artisan
composer.json
composer.lock
package.json
phpunit.xml
vite.config.js
readme.md
```

---

## Dossier `app/`

### Models

#### Quote.php
Modèle principal du devis avec :
- Gestion des étapes de progression (`current_step`)
- Stockage JSON des données par étape :
  - `prepress_data` : étude technique (PAO, gestion projet, prototype)
  - `labor_data` : façonnage et conditionnement
  - `packaging_data` : emballages
  - `consumables_data` : consommables
- Méthodes utiles :
  - `updateProgress($step)` : met à jour l'étape actuelle
  - `getResumeUrl()` : retourne l'URL de reprise selon l'étape

**Constantes d'étapes** :
- `STEP_CREATE`
- `STEP_PREPRESS`
- `STEP_CALCULATE`
- `STEP_PRINTING`
- `STEP_CUTTING`
- `STEP_FINISHING`
- `STEP_SUMMARY`

#### QuoteItem.php
Modèle des lignes de devis avec :
- Relations : `quote`, `template`, `parent`, `children`
- Stockage JSON des calculs par étape :
  - `plates_data` : configuration plaques (poses, feuilles, coûts)
  - `print_data` : temps d'impression, encre, coûts
  - `cutting_data` : temps de découpe, coûts
  - `accessories` : accessoires liés à cet item

### Services

**QuoteService.php**

Service centralisé pour la gestion des devis :
- `getQuoteFromSession()` : récupère le devis en cours
- `createQuote()` : crée un nouveau devis brouillon
- `getOrCreateQuote()` : obtient ou crée le devis
- `addTemplateToQuote()` : ajoute un produit au devis
- `getCalculationItems()` : liste les items à calculer (gère kits/simples)
- `resetQuote()` : supprime le devis en cours
- `saveStep()` : sauvegarde les données d'une étape
- `getCalculationSteps()` : génère la séquence d'étapes de calcul
- `getNextStep()` : détermine l'étape suivante

**QuoteKitExpander.php**

Service pour l'expansion des kits en composants :
- Gestion des dimensions personnalisées
- Calcul des dimensions héritées/réduites
- Gestion des besoins d'impression par composant

**FlatDimensionsCalculator.php**

Service pour le calcul des dimensions à plat :
- Formules spécifiques pour ceintures de podium
- Support des croisillons
- Détection automatique des produits nécessitant un calcul

### Requests

**AddItemRequest.php**

Validation pour l'ajout d'un produit au devis :
- Vérification du template produit
- Validation des dimensions (hauteur, largeur, profondeur)
- Validation des accessoires
- Validation des dimensions personnalisées par composant

**StorePlatesRequest.php**

Validation pour l'étape des plaques :
- Vérification de la quantité
- Validation des poses par feuille
- Validation du mode de découpe

### Providers

**AppServiceProvider.php**

Fichier provider Laravel standard. Aucune logique personnalisée ajoutée dans les méthodes `register()` et `boot()`.

---

## Dossier `database/`

### Structure

- `factories/`
- `migrations/`
  - Migration ajout colonnes progression (`quotes`) : `current_step`, `prepress_data`, `labor_data`, etc.
  - Migration ajout colonnes calculs (`quote_items`) : `plates_data`, `print_data`, `cutting_data`, `accessories`
- `seeders/`
- `database.PostgreSQL`
- `.gitignore` (exclusion des fichiers PostgreSQL)

### Seeder principal

**DatabaseSeeder.php**

- Création d'un utilisateur de test
- Factory utilisateur disponible mais commentée

---

## Dossier `public/`

### Fichiers

- `.htaccess` : configuration Apache (rewrite, front controller Laravel)
- `index.php` : point d'entrée de l'application Laravel
- `favicon.ico`
- `robots.txt` : autorise l'indexation générale

---

## Dossier `resources/`

### CSS

**resources/css/app.css**

- Import Tailwind CSS
- Déclaration des sources Blade et JS
- Définition du thème et de la police (Instrument Sans)

### JavaScript

**resources/js/app.js**

- Charge le fichier `bootstrap.js`

**resources/js/bootstrap.js**

- Configuration Axios
- Ajout de l'en-tête `X-Requested-With`

---

## Dossier `resources/views/`

### 1. Calculator

Dossier central du calculateur de devis.

#### **index.blade.php**

- Page d'accueil du calculateur
- **Bouton "Nouveau Devis"** : reset complet (BDD + sessionStorage)
- **Liste des brouillons** avec actions :
  - Reprendre (restaure le devis depuis la BDD)
  - Supprimer
- Affichage de l'étape actuelle pour chaque brouillon

#### **create.blade.php**

**Étape 1 du devis**

- Recherche dynamique par catégorie
- Chargement des produits via API
- **Ajout de produits avec accessoires**
- **Gestion des kits** (composants automatiques)
- **Sauvegarde automatique en BDD** à chaque ajout
- **Chargement depuis BDD** si reprise de brouillon
- Redirection vers étude technique

**Nouveautés** :
- Chargement du devis depuis la BDD si `quote_id` en session
- Envoi des accessoires au serveur lors de l'ajout d'un produit
- Plus de `loadDraft()` automatique (évite les doublons)

#### **prepress.blade.php**

**Étude technique**

- Configuration PAO (heures, taux horaire, marge)
- Gestion de projet (heures, taux horaire, marge)
- Prototype optionnel :
  - Bureau d'étude
  - Matière proto + étui
  - Envoi
- **Sauvegarde automatique en BDD** via `saveStep`
- Calcul temps total + coût

#### **calculate.blade.php**

**Calcul du nombre de poses par plaque**

- Gestion des modes de découpe :
  - Avec marges (10mm)
  - Bord à bord
- Algorithme d'optimisation :
  - Layouts purs (horizontal/vertical)
  - Layouts mixtes multi-bandes
- Calcul automatique du nombre de plaques
- Visualisation graphique via `<canvas>`
- Sélection configuration optimale / alternative
- **Sauvegarde automatique en BDD** via `saveStep`

#### **printing.blade.php**

**Calcul des coûts d'impression**

- Gestion des types d'impression (recto / verso)
- Support double impression (2 plaques simultanées)
- Majoration applat (+5% configurable)
- Calcul :
  - Temps machine (basé sur surface réelle)
  - Consommation d'encre (ajustable par intensité)
  - Coût encre + temps
- **Sauvegarde automatique en BDD** via `saveStep`
- Prise en compte des plaques partielles

#### **cutting.blade.php**

**Calcul des temps et coûts de découpe**

- **Mode V1** (recommandé) : temps/plaque depuis la fiche produit
- **Mode V2** (fallback) : estimation via vitesse/complexité
- Gestion :
  - Coupant uniquement
  - Coupant + rainant
  - Complexité des formes (simple / modéré / complexe)
- Vitesse machine réelle basée sur mesures terrain
- Calage / paramétrage (temps fixe)
- **Sauvegarde automatique en BDD** via `saveStep`
- Calcul du coût horaire
- Cumul impression + découpe

#### **finishing.blade.php**

**Façonnage & Conditionnement**

- Modes de conditionnement :
  - Kit unitaire (1 min/kit)
  - À plat sur palette (30 sec/PLV)
  - Étui unitaire (30 sec/PLV)
- Temps de façonnage :
  - Saisie par PLV
  - Saisie totale
- **Emballages** (type `packaging`) : autocomplete + quantité/PLV
- **Consommables** (type `consumable`) : autocomplete + quantité/PLV
- **Sauvegarde automatique en BDD** via `saveStep`
- Calcul coût humain (30 €/h)

#### **summary.blade.php**

**Récapitulatif du devis**

- Affichage détaillé de tous les postes :
  - Étude technique
  - Plaques (info + coût matière)
  - Accessoires (tous produits)
  - Emballages
  - Consommables
  - Impression (somme tous produits)
  - Découpe (somme tous produits)
  - Façonnage + Conditionnement
- **Total HT global**
- Liste des produits avec leurs données
- Bouton "Réinitialiser le devis"
- **Debug BDD** : affichage des quote_items enregistrés

---

### 2. Commands

#### **index.blade.php**

- Liste paginée des commandes
- Statistiques globales :
  - Nombre de commandes
  - Nombre de produits
  - Chiffre total HT
- Tableau récapitulatif avec accès au détail

---

## Dossier `routes/`

### **web.php**

Routes principales de l'application :

#### Commandes

- `/commands` : liste
- `/commands/{id}` : détail

#### Calculateur

- `/calculator` : page d'accueil
- `/calculator/create` : création/modification devis
- `/calculator/products/{category}` : produits par catégorie
- `/calculator/product/{id}` : détails d'un produit
- `/calculator/items` : ajout produit au devis (POST)
- `/calculator/prepress` : étude technique
- `/calculator/calculate` : calcul plaques
- `/calculator/printing` : impression
- `/calculator/cutting` : découpe
- `/calculator/finishing` : façonnage
- `/calculator/consumables` : recherche consommables/emballages
- `/calculator/summary` : récapitulatif
- `/calculator/reset` : réinitialiser devis (POST)

**Nouveautés - Gestion des brouillons** :
- `/calculator/drafts` : liste des brouillons (GET)
- `/calculator/resume/{quote}` : reprendre un brouillon (POST)
- `/calculator/drafts/{quote}` : supprimer un brouillon (DELETE)
- `/calculator/save-step` : sauvegarder une étape (POST)
- `/calculator/quote/{quote}` : récupérer un devis complet (GET)

#### Administration

Routes REST sous le préfixe `/admin` :
- Catégories
- Fournisseurs
- Matières
- Accessoires
- Types d'impression
- Finitions
- Produits
- Templates produits
- Options produits

Gestion avancée des templates :
- Ajout / suppression de composants
- Ajout / suppression d'options
- Ajout / suppression d'accessoires

### **console.php**

Commande artisan par défaut `inspire`.

---

## Dossier `storage/`

Structure Laravel standard :
- `app`
- `framework`
- `logs`
- `private` / `public`
- fichiers `.gitignore`

---

## Autres dossiers et fichiers

- **tests/** : présent mais non utilisé
- **vendor/** : dépendances PHP
- **composer.json / lock** : dépendances backend
- **package.json** : dépendances frontend
- **vite.config.js** : configuration Vite
- **.env / .env.example** : configuration environnement
- **artisan** : CLI Laravel

---

## Fonctionnement global du calculateur

### Flux utilisateur

1. **Création de devis** : sélection de produits avec accessoires
2. **Étude technique** : PAO, gestion projet, prototype optionnel
3. **Calcul des plaques** : optimisation poses, sélection configuration
4. **Impression** : temps machine, encre, coûts
5. **Découpe** : temps, vitesse, complexité, coûts
6. **Façonnage** : conditionnement, emballages, consommables
7. **Récapitulatif** : total HT global

### Architecture technique

**sessionStorage** :
- Cache temporaire pour fluidité UI
- Synchronisé avec la BDD à chaque étape

**Base de données** :
- Source de vérité
- Sauvegarde automatique à chaque étape
- Permet la reprise de brouillons

**Cycle de vie d'un devis** :
1. Création → `Quote` en BDD (status: `draft`)
2. Ajout produits → `QuoteItem` en BDD
3. Chaque étape → mise à jour colonnes JSON
4. Progression → `current_step` + `last_progress_at`
5. Reprise → chargement depuis BDD → restauration `sessionStorage`

---

## Architecture et bonnes pratiques

### Séparation des responsabilités

L'application suit le principe **Single Responsibility Principle (SRP)** :

- **Controllers** : Gestion des requêtes HTTP (entrées/sorties uniquement)
- **Services** : Logique métier (calculs, orchestration)
- **FormRequests** : Validation des données entrantes
- **Models** : Représentation des données et relations

### Injection de dépendances

Les services sont injectés via le constructeur des contrôleurs :

```php
public function __construct(protected QuoteService $quoteService) {}
```

Laravel résout automatiquement les dépendances, facilitant les tests et la maintenance.

### Avantages de cette architecture

1. **Maintenabilité** : Chaque classe a une responsabilité unique
2. **Testabilité** : Les services peuvent être testés indépendamment
3. **Réutilisabilité** : La logique métier est centralisée et réutilisable
4. **Évolutivité** : Facile d'ajouter de nouvelles fonctionnalités

---

## État du projet

- ✅ Application fonctionnelle
- ✅ Calculateur métier avancé
- ✅ **Système de brouillons opérationnel**
- ✅ **Sauvegarde BDD à chaque étape**
- ✅ **Reprise automatique là où l'utilisateur s'est arrêté**
- ✅ Base solide pour évolutions futures

---

## Environnement & configuration

Le projet utilise un environnement Laravel standard configuré pour un usage local.

### Variables d'environnement (.env)

Configuration principale utilisée lors du développement :

#### Application
```
APP_NAME=Laravel
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost
```

#### Locales
```
APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US
```

#### Base de données
```
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=kontfeel_calculator
DB_USERNAME=telmaferreiratorres
DB_PASSWORD=(vide)
```

#### Sessions & cache
```
SESSION_DRIVER=file
SESSION_LIFETIME=120
CACHE_STORE=database
QUEUE_CONNECTION=database
```

#### Logs
```
LOG_CHANNEL=stack
LOG_LEVEL=debug
```

#### Mail
```
MAIL_MAILER=log
```

#### Frontend / Vite
```
VITE_APP_NAME=${APP_NAME}
```

Le fichier `.env.example` est présent en racine et sert de modèle pour la configuration sur d'autres environnements.

---

**Fin de la documentation.**

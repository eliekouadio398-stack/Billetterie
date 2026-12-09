# TicketHub — API de billetterie (dépôt de départ)

Projet fil rouge du module **Back-end avancé : Laravel, API et données** (IFRAN · B3 DEV).

Vous construisez, en équipe, l'API back-end d'une plateforme de billetterie d'événements : concerts, matchs, conférences. Ce dépôt fournit le socle : Laravel, l'environnement Docker, le modèle de données et un jeu de données volumineux. **Aucun endpoint n'est encore écrit** : c'est votre travail, séance après séance.

## Démarrage

### Prérequis

- Git
- Docker Desktop démarré, avec Docker Compose v2 (`docker compose`)

PHP et Composer sont utilisés dans le conteneur `app` : il n'est pas nécessaire de les installer sur la machine. Sous Linux, renseignez `USER_ID` et `GROUP_ID` dans `.env` avec les résultats de `id -u` et `id -g`.

### Installation

1. Clonez le dépôt de l'équipe et ouvrez son dossier :

   ```bash
   git clone <URL_DU_DEPOT>
   cd Billetterie
   ```

2. Créez `.env` depuis le modèle, sans remplacer un fichier existant :

   ```powershell
   Copy-Item .env.example .env
   ```

   Sous macOS ou Linux, utilisez `cp .env.example .env` uniquement si `.env` n'existe pas déjà. Les valeurs par défaut de `.env.example` correspondent à `docker-compose.yml`, notamment `DB_HOST=mysql`, la base `billetterie` et `SEED_SCALE=small`. Ne publiez jamais `.env`.

3. Vérifiez que Docker Desktop est démarré, puis construisez l'image PHP et démarrez MySQL et Redis :

   ```bash
   docker compose build app
   docker compose up -d mysql redis
   ```

4. Installez les dépendances PHP dans le conteneur, puis démarrez les quatre services :

   ```bash
   docker compose run --rm app composer install
   docker compose up -d
   ```

   Compose attend que MySQL et Redis soient sains avant de démarrer `app`. Le service `mailpit` expose son interface sur `http://localhost:8025`.

5. Générez la clé Laravel lors de la première installation uniquement, puis créez les tables et les données de démonstration :

   ```bash
   docker compose exec app php artisan key:generate
   docker compose exec app php artisan migrate --seed
   ```

   Le seed utilise `SEED_SCALE=small` par défaut. Ne choisissez pas `full` pour le travail courant : il génère environ 500 000 billets. Les identifiants de démonstration et leurs mots de passe sont indiqués dans la section [Comptes de démonstration](#comptes-de-démonstration).

### Vérifications et commandes courantes

L'API répond sur `http://localhost:8000` et son endpoint de santé est [`http://localhost:8000/up`](http://localhost:8000/up). Pour vérifier les migrations, les tests et les outils de qualité :

```bash
docker compose exec app php artisan migrate:status
docker compose exec app php artisan test
docker compose exec app ./vendor/bin/pint --test
docker compose exec app ./vendor/bin/phpstan analyse --memory-limit=1G
docker compose exec app composer check
```

Le script `composer check` lance Pint en mode vérification, Larastan puis Pest. Le script Composer `test` peut également être lancé seul avec `docker compose exec app composer test`. Les commandes `artisan`, Composer et les outils PHP du projet doivent être lancés dans `app`, pas avec le PHP local.

### Arrêter les services

```bash
docker compose stop
```

Pour arrêter et supprimer les conteneurs tout en conservant les volumes de données :

```bash
docker compose down
```

N'ajoutez pas `-v` à `docker compose down` sauf si vous souhaitez explicitement supprimer les volumes MySQL et Redis.

## Workflow de contribution

Chaque contribution se fait sur une branche dédiée, jamais directement sur `main`. Vérifiez le nom du remote d'équipe avec `git remote -v` ; les commandes ci-dessous utilisent `origin` comme nom d'exemple.

1. Mettez à jour `main`, puis créez une branche pour le ticket :

   ```bash
   git switch main
   git pull --ff-only origin main
   git switch -c feat/BIL-123-description
   ```

2. Modifiez uniquement le périmètre du ticket, lancez `docker compose exec app composer check`, puis créez des commits clairs :

   ```bash
   git add chemin/vers/fichier
   git commit -m "feat: describe the change"
   git push -u origin feat/BIL-123-description
   ```

3. Ouvrez une Pull Request vers `main`, décrivez les changements et les vérifications, puis demandez une revue à un autre membre de l'équipe.
4. Après une approbation et la réussite des contrôles, fusionnez la Pull Request dans `main`. Ne fusionnez pas votre propre Pull Request sans la revue requise.

Les responsables du dépôt doivent protéger `main` dans les paramètres GitHub : exiger une Pull Request et au moins une approbation avant fusion, et empêcher les changements directs. Vérifiez le nom du remote avant de pousser ; il peut différer de `origin`.

## Ce que contient le dépôt

| Élément          | Détail                                                                           |
| ---------------- | -------------------------------------------------------------------------------- |
| Framework        | Laravel 13, PHP 8.4                                                              |
| Environnement    | Docker Compose : `app` (PHP-FPM + Nginx), `mysql` (8.4), `redis` (7), `mailpit`  |
| Authentification | Laravel Sanctum installé (utilisé à partir de la séance 3)                       |
| Tests            | Pest, sur une base MySQL dédiée `billetterie_testing`                            |
| Qualité          | Laravel Pint (preset `laravel`), Larastan niveau 5 (`phpstan.neon`)              |
| Routes           | Toutes les routes d'API sont sous `/api/v1`, à déclarer dans `routes/api_v1.php` |

### Adresses utiles

| Service                    | Adresse                                                                                |
| -------------------------- | -------------------------------------------------------------------------------------- |
| API                        | http://localhost:8000 (santé : `/up`)                                                  |
| Mailpit (e-mails envoyés)  | http://localhost:8025                                                                  |
| MySQL depuis votre machine | `127.0.0.1:3307`, base `billetterie`, utilisateur `billetterie`, mot de passe `secret` |
| Redis depuis votre machine | `127.0.0.1:6380`                                                                       |

Un port est déjà pris sur votre machine ? Changez `APP_PORT`, `FORWARD_DB_PORT`… dans `.env`.

> **Sous Linux** : renseignez `USER_ID` et `GROUP_ID` dans `.env` avec le résultat de `id -u` et `id -g`, puis reconstruisez l'image (`docker compose build app`). Sinon, les fichiers créés par `artisan` appartiendront à un autre utilisateur.

## Modèle de données

```
users ──< events >── venues
  │         │
  │         └──< ticket_categories ──< tickets >── orders >── users
  └──< orders
```

| Table               | Contenu                                                                             | Points d'attention                                    |
| ------------------- | ----------------------------------------------------------------------------------- | ----------------------------------------------------- |
| `users`             | Utilisateurs, avec un `role` : `customer`, `organizer`, `admin`                     | Enum `App\Enums\UserRole`                             |
| `venues`            | Lieux : nom, ville, capacité                                                        |                                                       |
| `events`            | Événements : `title`, `category`, `status`, `starts_at`, `organizer_id`, `venue_id` | `status` : `draft`, `published`, `cancelled`          |
| `ticket_categories` | Catégories de billets d'un événement : `name`, `price`, `currency` (XOF), `quota`   | Places restantes = `quota` − nombre de billets émis   |
| `orders`            | Commandes d'un client pour un événement : `status`, `total`, `paid_at`              | `status` : `pending`, `paid`, `cancelled`, `refunded` |
| `tickets`           | Billets émis : `code` (UUID encodé dans le QR), `holder_name`, `scanned_at`         |                                                       |

Les relations Eloquent sont déclarées dans `app/Models` (par exemple `Event::venue()`, `Event::ticketCategories()`, `Event::tickets()`, `TicketCategory::tickets()`).

## Données

### Comptes de démonstration

Mot de passe commun : `password`.

| Rôle           | E-mail                        |
| -------------- | ----------------------------- |
| Administrateur | `admin@tickethub.test`        |
| Organisateur   | `organisateur@tickethub.test` |
| Client         | `client@tickethub.test`       |

### Volume du jeu de données

La variable `SEED_SCALE` du fichier `.env` choisit le volume généré par `php artisan migrate --seed` :

| Valeur               | Volume                                                     | Durée indicative              |
| -------------------- | ---------------------------------------------------------- | ----------------------------- |
| `small` (par défaut) | ~500 utilisateurs, 200 événements, ~5 000 billets          | quelques secondes             |
| `full`               | ~200 000 utilisateurs, 20 000 événements, ~500 000 billets | 20 s à 2 min selon la machine |

Travaillez au quotidien en `small`. Passez en `full` pour les mesures de performance :

```bash
docker compose exec -e SEED_SCALE=full app php artisan migrate:fresh --seed
```

Le jeu de données est déterministe : deux équipes qui lancent le même seed obtiennent les mêmes données, ce qui rend vos mesures comparables.

### Factories pour les tests

Chaque modèle a sa factory, avec des états prêts à l'emploi :

```php
User::factory()->organizer()->create();
Event::factory()->published()->upcoming()->create();
Event::factory()->draft()->create();
Event::factory()->past()->create();
TicketCategory::factory()->quota(1)->for($event)->create();
Order::factory()->paid()->create();
Ticket::factory()->scanned()->create();
```

## Commandes courantes

Toutes les commandes PHP s'exécutent **dans le conteneur** `app` :

```bash
docker compose exec app php artisan test           # tests Pest
docker compose exec app ./vendor/bin/pint           # formatage du code
docker compose exec app ./vendor/bin/phpstan analyse --memory-limit=1G   # analyse statique
docker compose exec app php artisan tinker          # console interactive
docker compose exec app php artisan route:list --path=api
```

## Lab de réplication (séance 5)

Le fichier `docker-compose.replication.yml` ajoute un réplica MySQL (`mysql-replica`, port `3308`) branché sur la source par réplication GTID. Le mode d'emploi est dans l'énoncé de la séance 5 ; le script `docker/mysql/replication/start-replica.sh` démarre la réplication.

## Architecture attendue

Chaque endpoint suit le même découpage (voir l'énoncé de la séance 1) :

| Couche       | Rôle                                     | Emplacement                 |
| ------------ | ---------------------------------------- | --------------------------- |
| Route        | URL versionnée vers un contrôleur        | `routes/api_v1.php`         |
| Form Request | Validation de l'entrée (422 si invalide) | `app/Http/Requests/Api/V1/` |
| Action       | Logique métier, indépendante de HTTP     | `app/Actions/`              |
| API Resource | Format de la réponse JSON : le contrat   | `app/Http/Resources/V1/`    |

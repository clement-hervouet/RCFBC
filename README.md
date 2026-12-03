# RCFBC

Result Checker For Basketball Clubs : site public qui affiche les résultats d'un club de basket, alimenté par l'[API FFBB](https://ffbb-api.desimone.fr/).

- Site public : `espbb.clement-hervouet.fr`
- Administration : `admin.espbb.clement-hervouet.fr` (aucun lien depuis le site public)

Stack : PHP 8.3, Laravel 13, MySQL 8, Caddy.

## Fonctionnement des données

L'API ne garde qu'une dizaine de jours de matchs. La commande `php artisan ffbb:sync` copie les équipes et les matchs du club configuré dans MySQL, sans jamais rien supprimer : l'historique de la saison se construit au fil des synchronisations. Le site lit uniquement la base locale.

La synchro tourne via le planificateur Laravel : toutes les heures du samedi 10 h au dimanche 20 h, et à 6 h et 18 h le reste de la semaine (`app/Support/SyncWindow.php`). Tant qu'aucun club n'est choisi dans l'admin, elle ne fait rien.

## Premier lancement

1. Créer le compte admin : `php artisan admin:create vous@exemple.fr` (le mot de passe est demandé, 12 caractères minimum). Relancer la même commande réinitialise le mot de passe.
2. Ouvrir `https://admin.espbb.clement-hervouet.fr/login` et se connecter.
3. L'assistant demande le club (recherche par nom), puis les couleurs d'accent. Le site public s'affiche une fois ces deux étapes faites.

## Installation avec Docker

```sh
cp .env.example .env          # puis DB_HOST=mysql et un DB_PASSWORD
docker compose up -d --build
docker compose exec app composer install --no-dev --optimize-autoloader
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --force
```

Caddy obtient les certificats HTTPS pour `PUBLIC_DOMAIN` et `ADMIN_DOMAIN`. Les deux noms doivent pointer vers le serveur.

## Installation sans Docker (Caddy + PHP-FPM + MySQL)

1. Cloner le dépôt, par exemple dans `/srv/rcfbc`, puis `composer install --no-dev --optimize-autoloader`.
2. `cp .env.example .env`, renseigner la base MySQL, puis `php artisan key:generate` et `php artisan migrate --force`.
3. Copier `deploy/Caddyfile` dans la configuration de Caddy (adapter le chemin et le socket PHP-FPM).
4. Donner à l'utilisateur PHP-FPM les droits d'écriture sur `storage/` et `bootstrap/cache/`.
5. Ajouter la tâche cron du planificateur :
   ```
   * * * * * cd /srv/rcfbc && php artisan schedule:run >> /dev/null 2>&1
   ```

## Démo locale avec Docker Desktop

Tout est inclus (PHP, MySQL, Caddy, synchro planifiée), aucune configuration :

```sh
docker compose -f compose.local.yml up --build
```

Le premier lancement installe les dépendances (quelques minutes). Ensuite :

- Site public : http://localhost:8080
- Admin : http://admin.localhost:8080/login, avec `admin@example.com` / `changez-moi-123` (modifiables dans `compose.local.yml`)

Pour tout arrêter : `docker compose -f compose.local.yml down` (ajouter `-v` pour effacer aussi la base).

## Démo locale (sans Docker ni MySQL)

Prérequis : PHP 8.3 et Composer.

```sh
composer install
cp .env.example .env && php artisan key:generate
# dans .env : DB_CONNECTION=sqlite, supprimer la ligne DB_DATABASE,
#             PUBLIC_DOMAIN=localhost, ADMIN_DOMAIN=admin.localhost,
#             APP_ENV=local, APP_DEBUG=true, SESSION_SECURE_COOKIE=false
touch database/database.sqlite && php artisan migrate
php artisan admin:create vous@exemple.fr
php artisan serve
```

Puis ouvrir http://admin.localhost:8000/login pour le paramétrage et http://localhost:8000 pour le site public.

## Développement

```sh
composer install
cp .env.example .env && php artisan key:generate
php artisan test
php artisan ffbb:sync --club=8849   # synchro manuelle d'un club donné
```

## Git

`main` contient la version stable, `dev` la version en cours. Chaque fonctionnalité ou correctif part d'une branche dédiée, fusionnée dans `dev` par pull request. `dev` est fusionnée dans `main` à chaque version stable.

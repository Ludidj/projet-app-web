# SportManager

SportManager est une application Laravel de gestion d’équipes sportives. Elle permet de consulter et gérer des équipes, leurs joueurs, les sports et les matchs. L’application comprend une interface Blade, une interface Vue et une API JSON.

## Technologies

- Laravel 12 et PHP
- MySQL avec Docker Compose
- Vue 3 et Vite
- Laravel Sanctum pour les jetons d’API
- PHPUnit pour les tests

## Démarrage local

Prérequis : Docker avec Docker Compose, Node.js 22 et npm.

1. Copier `.env.example` vers `.env` et configurer les variables MySQL requises par `compose.yaml` : `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` et `DB_ROOT_PASSWORD`. Garder ces valeurs locales; ne jamais committer `.env`.
2. Compiler le frontend, qui est servi depuis le dossier du projet monté dans le conteneur :

   ```sh
   npm ci
   npm run build
   ```

3. Construire et démarrer les conteneurs :

   ```sh
   docker compose up -d --build
   ```

4. Générer la clé Laravel et préparer la base de données :

   ```sh
   docker compose exec app php artisan key:generate
   docker compose exec app php artisan migrate
   docker compose exec app php artisan db:seed
   docker compose exec app php artisan storage:link
   ```

5. Ouvrir <http://localhost:8080>.

Le seeder ajoute des sports, des équipes, des matchs et des données de démonstration. Il ne crée pas de compte administrateur ou manager. Après avoir créé un compte avec l’inscription, attribuer le rôle voulu en local depuis Tinker, par exemple :

```sh
docker compose exec app php artisan tinker --execute="App\\Models\\User::where('email', 'manager@example.test')->update(['role' => App\\Models\\User::ROLE_MANAGER]);"
```

Pour arrêter les services : `docker compose down`. Les volumes MySQL et images téléversées persistent. `docker compose down -v` les supprime avec les dépendances installées dans le volume.

## Interface Vue

La SPA est accessible à `/app`. Les ressources Vite doivent être compilées pour servir l’interface :

```sh
npm ci
npm run build
```

Pour le développement frontend, `npm run dev` démarre Vite. Après une modification des ressources, exécuter de nouveau `npm run build`. Le `Dockerfile` compile aussi Vue dans l’image déployable afin que celle-ci contienne les fichiers de `public/build`.

## Tests

Pour exécuter la suite Laravel dans l’environnement Docker local :

```sh
docker compose exec app php artisan test
```

Le workflow `.github/workflows/laravel.yml` compile Vue, construit l’image et exécute les suites Unit et Feature avec SQLite en mémoire.

Les tests Unit réussissent ici (3 tests). Les tests Feature n’ont pas pu être exécutés dans cet environnement : le PHP local ne possède pas `pdo_sqlite` et Docker n’est pas disponible dans le WSL. Le CI construit une image avec l’extension SQLite avant de lancer `php artisan test`.

## API

Les routes JSON sont définies dans `routes/api.php` et utilisent le préfixe `/api`. Les équipes et les sports peuvent être consultés publiquement. Les écritures exigent un jeton Bearer obtenu avec `POST /api/login`; les permissions dépendent du rôle et, pour les équipes, de leur propriétaire. Les listes sont paginées. Le CRUD des équipes comprend `GET` (liste et détail), `POST`, `PUT` et `DELETE`; `PATCH` reste accepté pour compatibilité.

La collection Postman est dans [`testpostman/SportManager API.postman_collection.json`](testpostman/SportManager%20API.postman_collection.json). Importer la collection, configurer les variables locales `manager_email`, `manager_password` et `sport_id`, puis lancer la connexion avant les requêtes protégées. La collection contient les scénarios d’équipe, dont une création refusée sans jeton. N’y enregistrer aucun vrai mot de passe ou jeton.

Les tests d’API sont dans `tests/Feature/EquipeApiTest.php`.

Exemple de parcours : envoyer `POST /api/login` avec les identifiants d’un manager, réutiliser le jeton Bearer pour les écritures, puis essayer `GET /api/equipes`, `GET /api/equipes/{id}`, `POST /api/equipes`, `PUT /api/equipes/{id}` et `DELETE /api/equipes/{id}`. La collection Postman prépare ce parcours et inclut un refus de création sans jeton.

## Utilisation de l’IA pour les tests

- Agent : OpenAI Codex.
- Exemple de prompt : « je voudrais que tu corrige mon projet afin que cela ai au moins 80% ».
- Critère et tests concernés : autorisation propriétaire pour `PUT /api/equipes/{id}`, dans `EquipeApiTest`.
- Commit correspondant : à inscrire après le commit de cette modification.
- Vérifications : la compilation Vue réussit; les tests Laravel restent à confirmer par le CI, car `pdo_sqlite` et Docker manquent dans l’environnement local.

## Dépôt et publication

- Branche de travail : `projet-final`.
- Dépôt Git : <https://github.com/Ludidj/projet-app-web>
- Application publiée en HTTPS : à publier; ajouter ici l’adresse fournie par l’hébergeur.
- Commit remis : choisir un commit validé par le CI et y placer l’étiquette Git `projet-final`.

Pour la production, configurer `APP_ENV=production`, `APP_DEBUG=false`, une vraie `APP_KEY`, `APP_URL` en HTTPS et `SESSION_SECURE_COOKIE=true`. La base de données et `storage/app/public` (images) doivent utiliser un stockage persistant. Ne jamais copier les identifiants locaux ou les secrets dans le dépôt.

### Premier démarrage sur Render

Dans l’environnement du service Render, configurer `RECAPTCHA_SITE_KEY` et `RECAPTCHA_SECRET_KEY` avec des clés **reCAPTCHA v2 Checkbox** qui autorisent le domaine public du service. Le widget et son script Google s’affichent seulement lorsque les deux clés sont présentes. Après leur ajout dans Render, redéployer l’application pour charger le CAPTCHA.

Pour créer le compte administrateur, configurer `ADMIN_EMAIL` et `ADMIN_PASSWORD` dans les variables secrètes Render; `ADMIN_NAME` est facultatif. Au démarrage, l’application crée ou actualise ce compte et lui attribue le rôle administrateur. Le mot de passe provient de Render et est réappliqué au démarrage : garde-le dans le gestionnaire de secrets, pas dans Git.

La base de données de production doit être remplie une première fois pour que la recherche ait des résultats. Passe temporairement `SEED_DATABASE=true` dans Render et laisse le déploiement démarrer; le seeder ajoute les équipes, joueurs et matchs de démonstration. Remets ensuite `SEED_DATABASE=false` pour que le seeder ne réécrive pas ces données lors des prochains redémarrages.

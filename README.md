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

1. Copier `.env.example` vers `.env` et configurer les variables MySQL requises par `compose.yaml` : `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` et `DB_ROOT_PASSWORD`. 
2. Compiler le frontend, qui est servi depuis le dossier du projet monté dans le conteneur :

3. Construire et démarrer les conteneurs :
   docker compose up -d --build
4. Générer la clé Laravel et préparer la base de données :

   docker compose exec app php artisan key:generate
   docker compose exec app php artisan migrate

5. Ouvrir <http://localhost:8080>.




Pour arrêter les services : `docker compose down`. 



Pour le développement frontend, `npm run dev` démarre Vite

## Tests

Pour exécuter les test:
docker compose exec app php artisan test
Le workflow `.github/workflows/laravel.yml` compile Vue, construit l’image et exécute les suites Unit et Feature avec SQLite en mémoire.
Les tests Unit réussissent

## API

Les routes JSON sont définies dans `routes/api.php` et utilisent le préfixe `/api`. Les équipes et les sports peuvent être consultés publiquement. Les écritures exigent un jeton Bearer obtenu avec `POST /api/login`; les permissions dépendent du rôle et, pour les équipes, de leur propriétaire. Les listes sont paginées. Le CRUD des équipes comprend `GET` (liste et détail), `POST`, `PUT` et `DELETE`; `PATCH` reste accepté pour compatibilité.

La collection Postman est dans [`testpostman/SportManager API.postman_collection.json`]


## Dépôt et publication

- Branche de travail : `projet-final`.
- Dépôt Git : <https://github.com/Ludidj/projet-app-web>
- Application publiée en HTTPS : https://sportmanager-xo40.onrender.com/app/



## fonctionnement de mon projet

Mon projet ets une application qui permet a l'Admin/ressources/coach humaine de gerer des activitee parascolaire avec des joueur et equipe. Comme dans toute facilité, les ressources humaines se chargent d'obtenire le sinformation d'un employé ou eleves afin de l'entrer dans la base de données du systeme. Dans cette application, L'admin s'occupe d'ajouter des joueur existant (compte joueur) sur le site en y attribuant l'email que ces utilisateur la ou utiliser pour creer un compte.Quand cela est fait, les joueur apparaissent dans la liste de joueur que le coach peut ajouter a une equipe. 

Le coach ensuite creer un eequipe qui peut modifier ou supprimer en indiquant ca division, son nom le sport qu'il joue. Le coach peut ajouter un match entre deux equipes qui pratiquent le meme sport .Ces matchs la apparaitront dans la section "moncompte" de sjoueurs concernés. Le coach peut ensuite changer le status d'un match par exemple l'annuler et le garder comme "à venir"`

Le joueur peut seulement consulter des co euipier, ces match et vois dans quel equipe il a été ajouter.
# MEMO

## About This project

PHP Tasks reminders (PWA).
- You can add/remove tasks for some domains (car, health, child, animal.) to avoid
to forgot them. 
- You can add attachments (for premium members only).
- You can share expenses between family members / friends.
- You can follow expenses by category year after year.
- You can set reminders to receive notifications on the relevant date
For this feature, you need to set Pusher.com > Beam API KEY in your .env.

Démo: https://memo.gameandme.fr/

## Installation
- git clone git@github.com:ynizon/memo.git
- cd memo
- composer install
- mv .env.example .env
- php artisan key:generate
- (if you need reminders, go to Pusher.com then set your Beam API KEY in your .env)

If you want admin@admin.com / admin user, use
- php artisan migrate --seed

If you don't want
- php artisan migrate

## Docker

L'image `ynizon/memo` est construite et publiée sur Docker Hub par GitHub Actions (`.github/workflows/docker.yml`)
à chaque push sur `main` (tag `latest`) et pour chaque tag `v1.2.3`. Secrets GitHub nécessaires :
`DOCKERHUB_USERNAME` et `DOCKERHUB_TOKEN`.

```bash
docker compose up -d          # http://localhost:8080
```

Tout ce qui doit être conservé est dans le volume partagé `/data` (`./data` par défaut, `MEMO_DATA` pour le changer) :

- `.env` : créé au premier démarrage depuis `.env.example`, avec une `APP_KEY` générée.
  Ne jamais changer cette clé : elle chiffre aussi les mots de passe Linxo.
- `database.sqlite` : la base (pour reprendre une base existante, la copier dans `data/` avant le démarrage).
- `storage/` : pièces jointes, logs, profil Chrome de l'import Linxo.

Le conteneur applique les migrations au démarrage et lance les tâches planifiées, dont l'import Linxo quotidien
(`php artisan linxo:import`) : `RUN_MIGRATIONS=0` / `RUN_SCHEDULER=0` pour les désactiver.

## Theme
Creative TIM
https://corporate-ui-dashboard-laravel.creative-tim.com/laravel-examples/users-management

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Screenshots

<img src="public/screenshots/1.png">
<img src="public/screenshots/2.png">
<img src="public/screenshots/3.png">


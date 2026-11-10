# Docker (développement local)

Le fichier `compose.yaml` lance Angular, l'API Symfony et MariaDB. La base du conteneur est indépendante de MySQL/XAMPP installé sur l'hôte.

## Prérequis

- Docker Engine et le plugin Docker Compose (`docker compose`)
- Git

## Premier démarrage

Depuis la racine du dépôt :

```bash
cp .env.docker.example .env
cp frontend/.env.example frontend/.env
```

Modifiez les mots de passe dans `.env` et remplacez `APP_SECRET` par une valeur aléatoire. Par exemple :

```bash
openssl rand -hex 32
```

Dans `frontend/.env`, définissez `API_URL` sur l'URL de l'API Symfony accessible depuis le navigateur. Sur cette machine, l'interface VirtualBox est `192.168.56.1`, donc l'URL est `http://192.168.56.1:8000/api`. Compose transmet cette variable au conteneur frontend, qui génère sa configuration au démarrage. Pour le lancement hors Docker, `npm start` et `npm run build` génèrent la même configuration à partir de `frontend/.env`.

Les mots de passe de base de données doivent rester composés de lettres, chiffres et `_` pour qu'ils soient utilisables tels quels dans l'URL Doctrine.

Construisez les images et démarrez les conteneurs :

```bash
docker compose up --build
```

Accès :

- Frontend : <http://192.168.56.1:4201>
- API Symfony : <http://192.168.56.1:8000/api>
- Connexion : `POST http://192.168.56.1:8000/api/auth/login`
- Redis : disponible uniquement dans le réseau Docker
- MariaDB depuis un client sur l'hôte : `127.0.0.1:3307`

Au premier démarrage, MariaDB initialise le schéma depuis `backend/bridgeApp_schema.sql`. Le backend attend que la base soit prête, applique les nouvelles migrations et génère une paire de clés JWT si elle n'existe pas. Le schéma fourni est enregistré comme étant à jour avec les migrations existantes.

## Commandes utiles

```bash
# Lancer en arrière-plan
docker compose up --build -d

# Afficher l'état et les journaux
docker compose ps
docker compose logs -f

# Exécuter une commande Symfony
docker compose exec backend php bin/console about

# Arrêter les conteneurs sans supprimer les données
docker compose down
```

Les données MariaDB sont conservées dans le volume Docker `bridge-app_bridge_database_data`. Les clés JWT et les fichiers téléversés ont aussi des volumes persistants. **Ne faites pas `docker compose down -v` si vous souhaitez conserver les données** : l'option `-v` supprime les volumes.

Les scripts de `/docker-entrypoint-initdb.d` ne s'exécutent qu'à la création initiale du volume de base. Si vous avez déjà un volume avec une base initialisée, les changements apportés à `bridgeApp_schema.sql` ne sont pas importés automatiquement.

## Données de démonstration

Après le démarrage, vous pouvez charger les enregistrements de démonstration :

```bash
docker compose exec -T database sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' < backend/bridgeApp_seed.sql
```

Le compte de démonstration défini dans le script est `demo_user` / `password123`. Il est uniquement destiné aux essais locaux.

## Reconstruire après une modification du code

```bash
docker compose up --build -d
docker compose logs -f backend frontend
```

Les ports du frontend et de l'API sont publiés sur l'interface VirtualBox `192.168.56.1`, afin qu'une machine virtuelle sur ce réseau (par exemple `192.168.56.10`) puisse y accéder. Cette configuration de développement ne doit pas être exposée à un réseau non fiable.

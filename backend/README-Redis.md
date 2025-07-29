# Configuration Redis pour le projet Backend

## Installation de Redis sur Windows

### Option 1 : Script automatique (Recommandé)
1. Ouvrir PowerShell en tant qu'administrateur
2. Exécuter : `Set-ExecutionPolicy -ExecutionPolicy RemoteSigned -Scope CurrentUser`
3. Exécuter : `.\install-redis.ps1`

### Option 2 : Installation manuelle
1. Télécharger Redis depuis : https://github.com/microsoftarchive/redis/releases
2. Télécharger le fichier `Redis-x64-3.0.504.zip`
3. Extraire dans `C:\Redis`
4. Ajouter `C:\Redis` au PATH système
5. Démarrer Redis : `redis-server`

### Option 3 : Avec Chocolatey
```powershell
# Installer Chocolatey d'abord
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://community.chocolatey.org/install.ps1'))

# Installer Redis
choco install redis-64
```

## Configuration du projet

### Environnement de développement
- Cache : Filesystem (pas besoin de Redis)
- Messenger : Doctrine (base de données MySQL)

### Environnement de production
- Cache : Redis
- Messenger : Redis Streams

## Variables d'environnement

### .env (développement)
```
REDIS_DSN=redis://localhost:6379
REDIS_URL=tcp://127.0.0.1:6379
PRICE_UPDATE_CHANNEL=price_updates_batch
MESSENGER_TRANSPORT_DSN=doctrine://default?queue_name=messenger
```

### .env.prod (production)
```
REDIS_DSN=redis://localhost:6379
REDIS_URL=tcp://127.0.0.1:6379
PRICE_UPDATE_CHANNEL=price_updates_batch
MESSENGER_TRANSPORT_DSN=redis://localhost:6379
```

## Commandes utiles

### Tester Redis
```bash
redis-cli ping
# Doit retourner : PONG
```

### Démarrer Redis
```bash
redis-server
```

### Vider le cache Redis
```bash
php bin/console cache:clear
```

### Configurer les transports Messenger
```bash
php bin/console messenger:setup-transports
```

## Basculer vers Redis

Une fois Redis installé et démarré, pour utiliser Redis en développement :

1. Modifier `.env` :
```
MESSENGER_TRANSPORT_DSN=redis://localhost:6379
```

2. Modifier `config/packages/cache.yaml` :
```yaml
framework:
    cache:
        app: cache.adapter.redis
```

3. Vider le cache :
```bash
php bin/console cache:clear
```

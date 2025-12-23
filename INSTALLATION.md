# Guide d'Installation Complet

## Installation des Prérequis

### 1. Installation de PHP et Extensions (Ubuntu/Debian)

```bash
# Installer PHP 8.1+ et les extensions nécessaires
sudo apt update
sudo apt install -y php8.1 php8.1-cli php8.1-common php8.1-mysql php8.1-pgsql \
    php8.1-xml php8.1-curl php8.1-mbstring php8.1-zip php8.1-intl php8.1-bcmath \
    php8.1-gd php8.1-sqlite3

# Vérifier l'installation
php -v
php -m | grep -E "pdo_mysql|pdo_sqlite|pdo_pgsql"
```

### 2. Installation de Composer

```bash
# Télécharger et installer Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# Vérifier l'installation
composer --version
```

### 3. Installation de MySQL/MariaDB

```bash
# Installation MySQL
sudo apt install mysql-server
sudo mysql_secure_installation

# OU Installation MariaDB
sudo apt install mariadb-server
sudo mysql_secure_installation

# Créer la base de données
sudo mysql -u root -p
CREATE DATABASE e_service CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'e_service_user'@'localhost' IDENTIFIED BY 'votre_mot_de_passe_securise';
GRANT ALL PRIVILEGES ON e_service.* TO 'e_service_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### 4. Installation de PostgreSQL (Alternative)

```bash
# Installation PostgreSQL
sudo apt install postgresql postgresql-contrib

# Créer la base de données
sudo -u postgres psql
CREATE DATABASE e_service;
CREATE USER e_service_user WITH PASSWORD 'votre_mot_de_passe_securise';
GRANT ALL PRIVILEGES ON DATABASE e_service TO e_service_user;
\q
```

## Configuration du Projet

### 1. Cloner le projet

```bash
git clone https://github.com/votre-organisation/e-service.git
cd e-service
```

### 2. Installer les dépendances PHP

```bash
composer install
```

### 3. Configurer les variables d'environnement

```bash
# Copier le fichier .env et l'adapter
cp .env .env.local

# Éditer .env.local avec vos paramètres
nano .env.local
```

Exemple de configuration `.env.local` :

```env
APP_ENV=dev
APP_SECRET=changez_cette_valeur_par_une_chaine_aleatoire_longue

# Pour MySQL
DATABASE_URL="mysql://e_service_user:votre_mot_de_passe_securise@127.0.0.1:3306/e_service?serverVersion=8.0.32&charset=utf8mb4"

# Pour PostgreSQL
# DATABASE_URL="postgresql://e_service_user:votre_mot_de_passe_securise@127.0.0.1:5432/e_service?serverVersion=16&charset=utf8"

MAILER_DSN=smtp://localhost:1025
```

### 4. Créer la structure de la base de données

```bash
# Créer la base de données (si pas déjà fait)
php bin/console doctrine:database:create

# Générer la migration
php bin/console make:migration

# Vérifier le fichier de migration dans migrations/
# Puis exécuter la migration
php bin/console doctrine:migrations:migrate
```

### 5. Créer des utilisateurs de test

Créer un fichier `src/DataFixtures/UserFixtures.php` :

```php
<?php

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserFixtures extends Fixture
{
    public function __construct(
        private UserPasswordHasherInterface $passwordHasher
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        // Créer un Permissionnaire
        $permissionnaire = new User();
        $permissionnaire->setEmail('permissionnaire@example.com');
        $permissionnaire->setNpi('NPI123456');
        $permissionnaire->setIfu('IFU789012');
        $permissionnaire->setFirstName('Jean');
        $permissionnaire->setLastName('Dupont');
        $permissionnaire->setOrganization('Entreprise ABC');
        $permissionnaire->setRoles(['ROLE_PERMISSIONNAIRE']);
        $permissionnaire->setPassword(
            $this->passwordHasher->hashPassword($permissionnaire, 'password')
        );
        $manager->persist($permissionnaire);

        // Créer un DAVU
        $davu = new User();
        $davu->setEmail('davu@example.com');
        $davu->setNpi('NPI654321');
        $davu->setIfu('IFU210987');
        $davu->setFirstName('Marie');
        $davu->setLastName('Martin');
        $davu->setRoles(['ROLE_DAVU']);
        $davu->setPassword(
            $this->passwordHasher->hashPassword($davu, 'password')
        );
        $manager->persist($davu);

        // Créer un DG
        $dg = new User();
        $dg->setEmail('dg@example.com');
        $dg->setNpi('NPI111222');
        $dg->setIfu('IFU333444');
        $dg->setFirstName('Pierre');
        $dg->setLastName('Durand');
        $dg->setRoles(['ROLE_DG']);
        $dg->setPassword(
            $this->passwordHasher->hashPassword($dg, 'password')
        );
        $manager->persist($dg);

        // Créer un Ministre
        $minister = new User();
        $minister->setEmail('minister@example.com');
        $minister->setNpi('NPI555666');
        $minister->setIfu('IFU777888');
        $minister->setFirstName('Sophie');
        $minister->setLastName('Laurent');
        $minister->setRoles(['ROLE_MINISTER']);
        $minister->setPassword(
            $this->passwordHasher->hashPassword($minister, 'password')
        );
        $manager->persist($minister);

        $manager->flush();
    }
}
```

Installer le bundle fixtures et charger les données :

```bash
# Installer le bundle fixtures
composer require --dev orm-fixtures

# Charger les fixtures
php bin/console doctrine:fixtures:load
```

### 6. Lancer le serveur de développement

```bash
# Option 1: Serveur PHP intégré
php -S localhost:8000 -t public/

# Option 2: Symfony CLI (si installé)
symfony serve

# Option 3: Docker (si configuré)
docker-compose up
```

Accéder à l'application : http://localhost:8000

## Comptes de Test

Après avoir chargé les fixtures :

| Rôle | Email | Mot de passe | NPI | IFU |
|------|-------|--------------|-----|-----|
| Permissionnaire | permissionnaire@example.com | password | NPI123456 | IFU789012 |
| DAVU | davu@example.com | password | NPI654321 | IFU210987 |
| DG | dg@example.com | password | NPI111222 | IFU333444 |
| Ministre | minister@example.com | password | NPI555666 | IFU777888 |

## Résolution des Problèmes Courants

### Erreur: "could not find driver"

```bash
# Vérifier les extensions PHP installées
php -m | grep pdo

# Installer l'extension manquante
sudo apt install php8.1-mysql  # Pour MySQL
sudo apt install php8.1-pgsql  # Pour PostgreSQL
sudo apt install php8.1-sqlite3  # Pour SQLite

# Redémarrer PHP-FPM si nécessaire
sudo systemctl restart php8.1-fpm
```

### Erreur: "Access denied for user"

Vérifier les informations de connexion dans `.env.local` et s'assurer que l'utilisateur de base de données a les bonnes permissions.

### Erreur: "Failed to clear cache"

```bash
# Donner les permissions d'écriture
sudo chmod -R 777 var/cache var/log
sudo chown -R www-data:www-data var/cache var/log
```

### Erreur de permissions sur les assets

```bash
# Réinstaller les assets
php bin/console importmap:install
php bin/console cache:clear
```

## Configuration pour la Production

### 1. Variables d'environnement

Configurer les variables d'environnement de production :

```env
APP_ENV=prod
APP_DEBUG=0
APP_SECRET=une_tres_longue_chaine_aleatoire_securisee

DATABASE_URL="mysql://user:password@db-server:3306/e_service_prod?serverVersion=8.0&charset=utf8mb4"

MAILER_DSN=smtp://smtp.example.com:587?encryption=tls&auth_mode=login&username=user&password=pass
```

### 2. Optimisations

```bash
# Installation des dépendances de production
composer install --no-dev --optimize-autoloader

# Compilation des assets
php bin/console importmap:install

# Vidage du cache
APP_ENV=prod php bin/console cache:clear
APP_ENV=prod php bin/console cache:warmup
```

### 3. Configuration du serveur web

Voir la section "Déploiement en Production" dans le README.md

## Support

Pour toute question :
- Documentation Symfony : https://symfony.com/doc
- Documentation Doctrine : https://www.doctrine-project.org
- Documentation Bootstrap : https://getbootstrap.com

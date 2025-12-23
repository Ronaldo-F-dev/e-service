# E-Service - Système de Gestion des Autorisations/Régularisations

Application Symfony avec Bootstrap 5 pour la gestion des processus d'autorisation et de régularisation.

## Description

Ce système gère le workflow complet des demandes d'autorisation et de régularisation avec les fonctionnalités suivantes :

### Acteurs du Système
- **Permissionnaire** : Soumission et suivi des demandes
- **DAVU** : Évaluation et instruction des demandes
- **DG** : Examen et validation des décisions
- **Ministre** : Signature finale des décisions

### Fonctionnalités Principales
- ✅ Workflow complet avec transitions d'états
- ✅ Système SLA avec alertes automatiques (J-5, J-2, H-4)
- ✅ Gestion de notifications en temps réel
- ✅ Authentification avec NPI et IFU
- ✅ Gestion de documents/pièces jointes
- ✅ Historique complet des changements d'état
- ✅ Interface Bootstrap 5 responsive

### Statuts du Workflow
1. **A_SUBMITTED** - Demande soumise
2. **A_RECV_EVAL** - En évaluation de recevabilité
3. **A_NOT_RECEIVABLE** - Non recevable (corrections requises)
4. **A_IN_INSTRUCTION** - En cours d'instruction
5. **A_AWAIT_COMPLEMENT** - En attente de complément d'information
6. **A_COMPLEMENT_RECEIVED** - Complément reçu
7. **A_AWAIT_ADJUSTMENT_DAVU** - En attente d'ajustement DAVU
8. **A_DG_REVIEW** - Examen par le DG
9. **A_AWAIT_SIGNATURE_MIN** - En attente de signature du Ministre
10. **A_ISSUED** - Décision délivrée
11. **A_ARCHIVED** - Archivée

## Prérequis

- PHP 8.1 ou supérieur
- Composer
- MySQL/MariaDB ou PostgreSQL
- Extension PHP : pdo_mysql ou pdo_pgsql
- Node.js et npm (optionnel pour le développement)

## Installation

### 1. Cloner le projet

```bash
git clone <repository-url>
cd e-service
```

### 2. Installer les dépendances

```bash
composer install
```

### 3. Configuration de la base de données

Éditer le fichier `.env` et configurer la connexion à la base de données :

```env
# Pour MySQL
DATABASE_URL="mysql://username:password@127.0.0.1:3306/e_service?serverVersion=8.0.32&charset=utf8mb4"

# Pour PostgreSQL
DATABASE_URL="postgresql://username:password@127.0.0.1:5432/e_service?serverVersion=16&charset=utf8"
```

### 4. Créer la base de données et les tables

```bash
# Créer la base de données
php bin/console doctrine:database:create

# Générer et exécuter la migration
php bin/console make:migration
php bin/console doctrine:migrations:migrate
```

### 5. Charger les données de test (optionnel)

```bash
# Créer des utilisateurs de test
php bin/console doctrine:fixtures:load
```

### 6. Lancer le serveur de développement

```bash
symfony serve
# ou
php -S localhost:8000 -t public/
```

Accéder à l'application sur : http://localhost:8000

## Structure du Projet

```
e-service/
├── config/
│   └── packages/
│       └── workflow.yaml          # Configuration du workflow
├── src/
│   ├── Controller/
│   │   ├── HomeController.php     # Contrôleur principal
│   │   ├── DemandeController.php  # Gestion des demandes
│   │   ├── DavuController.php     # Interface DAVU
│   │   ├── DgController.php       # Interface DG
│   │   └── MinisterController.php # Interface Ministre
│   ├── Entity/
│   │   ├── User.php               # Entité utilisateur
│   │   ├── Demande.php            # Entité demande
│   │   ├── StatusHistory.php      # Historique des statuts
│   │   ├── Document.php           # Documents joints
│   │   └── Notification.php       # Notifications
│   ├── Repository/
│   │   ├── UserRepository.php
│   │   ├── DemandeRepository.php
│   │   ├── StatusHistoryRepository.php
│   │   ├── DocumentRepository.php
│   │   └── NotificationRepository.php
│   └── Service/
│       ├── WorkflowManager.php    # Gestion du workflow
│       ├── SLAManager.php         # Gestion des SLA
│       └── NotificationService.php # Gestion des notifications
├── templates/
│   ├── base.html.twig             # Template de base
│   ├── components/
│   │   ├── _navbar.html.twig      # Barre de navigation
│   │   └── _sidebar.html.twig     # Menu latéral
│   ├── home/                      # Templates accueil
│   ├── demande/                   # Templates demandes
│   ├── davu/                      # Templates DAVU
│   ├── dg/                        # Templates DG
│   └── minister/                  # Templates Ministre
└── public/
    └── index.php
```

## Rôles et Permissions

### Définition des Rôles

```php
ROLE_USER           // Tous les utilisateurs authentifiés
ROLE_PERMISSIONNAIRE // Soumission de demandes
ROLE_DAVU           // Évaluation et instruction
ROLE_DG             // Examen des décisions
ROLE_MINISTER       // Signature finale
```

### Création d'utilisateurs

Pour créer un utilisateur :

```bash
php bin/console security:encode-password
```

Puis insérer manuellement dans la base de données ou créer un service d'inscription.

## Système SLA

### Délais

- **Autorisation** : 15 jours (360 heures)
- **Régularisation** : 24 heures (URGENT)

### Alertes

- **J-5** : Alerte warning pour le DAVU
- **J-2** : Alerte critical pour le DAVU et le DG
- **H-4** : Alerte urgente pour les régularisations

### Pause du SLA

Le SLA est automatiquement mis en pause lors de :
- Demande marquée comme non recevable
- Demande de complément d'information

Le SLA reprend lors de :
- Resoumission après correction
- Réception du complément d'information

## Notifications

Les notifications sont envoyées automatiquement lors des transitions :
- Nouvelle demande → DAVU et DG
- Demande recevable/non recevable → Permissionnaire
- Demande de complément → Permissionnaire
- Décision à examiner → DG
- Décision à signer → Ministre
- Décision délivrée → Permissionnaire
- Alertes SLA → DAVU et DG

## API Routes Principales

### Routes Publiques
- `GET /` - Page d'accueil
- `GET /login` - Page de connexion
- `POST /login` - Authentification

### Routes Permissionnaire
- `GET /dashboard` - Tableau de bord
- `GET /demande` - Liste des demandes
- `GET /demande/new` - Nouvelle demande
- `GET /demande/{id}` - Détails d'une demande
- `POST /demande/{id}/resubmit` - Resoumettre une demande

### Routes DAVU
- `GET /davu/dashboard` - Tableau de bord DAVU
- `GET /davu/evaluate/{id}` - Évaluer une demande
- `POST /davu/evaluate/{id}/receivable` - Marquer recevable
- `POST /davu/evaluate/{id}/not-receivable` - Marquer non recevable
- `GET /davu/instruct/{id}` - Instruire une demande
- `POST /davu/instruct/{id}/request-complement` - Demander complément
- `POST /davu/instruct/{id}/submit-decision` - Soumettre décision

### Routes DG
- `GET /dg/dashboard` - Tableau de bord DG
- `GET /dg/review/{id}` - Examiner une décision
- `POST /dg/review/{id}/approve` - Approuver
- `POST /dg/review/{id}/request-adjustment` - Demander ajustement

### Routes Ministre
- `GET /minister/dashboard` - Tableau de bord Ministre
- `GET /minister/sign/{id}` - Signer une décision
- `POST /minister/sign/{id}/confirm` - Confirmer signature

## Développement

### Créer une migration

```bash
php bin/console make:migration
php bin/console doctrine:migrations:migrate
```

### Créer un contrôleur

```bash
php bin/console make:controller NomController
```

### Créer une entité

```bash
php bin/console make:entity NomEntite
```

### Tester le workflow

```bash
# Vérifier la configuration du workflow
php bin/console debug:workflow demande_autorisation
```

### Développement Frontend

Les assets sont gérés via Symfony AssetMapper avec Bootstrap 5 importé via importmap.

Pour ajouter des packages JavaScript :

```bash
php bin/console importmap:require <package-name>
```

## Tests

```bash
# Exécuter les tests
php bin/phpunit
```

## Déploiement en Production

### 1. Optimiser l'autoloader

```bash
composer install --no-dev --optimize-autoloader
```

### 2. Vider le cache

```bash
APP_ENV=prod php bin/console cache:clear
```

### 3. Configuration de la base de données

Utiliser les variables d'environnement pour la configuration sensible.

### 4. Configuration du serveur web

Configurer Apache/Nginx pour pointer vers le dossier `public/`.

Exemple Apache :

```apache
<VirtualHost *:80>
    ServerName example.com
    DocumentRoot /var/www/e-service/public

    <Directory /var/www/e-service/public>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

## Sécurité

- ✅ Protection CSRF sur tous les formulaires
- ✅ Validation des données côté serveur
- ✅ Hashage sécurisé des mots de passe
- ✅ Contrôle d'accès basé sur les rôles
- ✅ Authentification NPI/IFU

## Support

Pour toute question ou problème :
- Consulter la documentation Symfony : https://symfony.com/doc
- Consulter la documentation Bootstrap : https://getbootstrap.com

## Licence

Propriétaire - Tous droits réservés

## Auteur

Développé avec Symfony 7.2 et Bootstrap 5

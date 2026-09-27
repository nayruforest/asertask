# ASERTask 🎯

[![PHP Version](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat&logo=php&logoColor=white)](https://www.php.net/)
[![Database](https://img.shields.io/badge/Database-MySQL%20%2F%20MariaDB-4479A1?style=flat&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![Docker](https://img.shields.io/badge/Docker-Enabled-2496ED?style=flat&logo=docker&logoColor=white)](https://www.docker.com/)
[![License: GPL v3](https://img.shields.io/badge/License-GPLv3-blue.svg)](https://www.gnu.org/licenses/gpl-3.0)
[![Interface](https://img.shields.io/badge/UI-Vanilla%20JS%20%26%20CSS3-F7DF1E?style=flat&logo=javascript&logoColor=black)](https://developer.mozilla.org/fr/)

**ASERTask** est une plateforme web intégrée dédiée aux associations étudiantes et structures événementielles. Elle centralise la **gestion des événements**, le **pilotage des tâches et sous-tâches hiérarchiques par pôle**, ainsi qu'un **système de Point de Vente (POS / Caisse & Stocks)** complet.

Développée en **PHP 8.2 natif orienté objet (MVC)** sans framework lourd, l'application est pensée pour être ultra-rapide, sécurisée, facilement déployable (Docker, Plesk, Apache) et autonome.

---

## 📑 Table des Matières

- [Fonctionnalités Principales](#-fonctionnalités-principales)
- [Architecture & Stack Technique](#-architecture--stack-technique)
- [Prérequis](#-prérequis)
- [Installation Rapide (Docker)](#-installation-rapide-docker)
- [Installation Manuelle (Serveur Web / Plesk)](#-installation-manuelle-serveur-web--plesk)
- [Comptes de Démonstration & Rôles](#-comptes-de-démonstration--rôles)
- [Configuration de la Messagerie (SMTP)](#-configuration-de-la-messagerie-smtp)
- [Arborescence du Projet](#-arborescence-du-projet)
- [Sécurité & Robustesse](#-sécurité--robustesse)
- [Licence](#-licence)

---

## ✨ Fonctionnalités Principales

### 📅 Gestion des Événements & Budgets
- Création et planification des événements associatifs (dates de début et de fin, lieu, description).
- Suivi du budget alloué par événement.
- Contrôle de visibilité : événements restreints (bureau / admin) ou ouverts à tous les membres.

### ✅ Pilotage des Tâches (2 Niveaux Hiérarchiques)
- **Tâches principales et sous-tâches** : organisation granulaire du travail associatif.
- **Auto-complétion intelligente** : lorsqu'une tâche mère possède des sous-tâches, elle se marque automatiquement comme terminée dès que l'ensemble de ses sous-tâches sont complétées.
- **Affectation double** : par membre responsable et par **pôle** d'activité (Logistique, Communication, Event, Présidence, Réussite, Partenariat, Trésorerie, Secrétariat).
- **Statuts en temps réel** : *À faire*, *En cours*, *Terminé*.
- **Notifications e-mail automatiques** : envoi d'une alerte personnalisée à l'utilisateur lors de l'assignation d'une tâche.

### 🛒 Point de Vente (POS / Caisse & Stocks)
- **Interface Caisse tactile & responsive** : design moderne *Dark Mode* glassmorphism optimisé pour les encaissements rapides.
- **Moyens de paiement multiples** : Carte Bancaire (CB), Espèces, Mixte.
- **Gestion dynamique des stocks** :
  - Décrémentation automatique des stocks lors de l'encaissement.
  - Badges visuels d'état : *En stock*, *Stock Bas* (< 10), *Rupture*.
- **Modification a posteriori d'une vente** :
  - Correction du mode de paiement.
  - Ajout d'articles manquants via menu déroulant du catalogue.
  - Ajustement des quantités (+ / -) ou suppression d'un article.
  - Réconciliation automatique et intègre des stocks magasin (décrémentation des ajouts, réinjection automatique des retraits) avec protection contre les ruptures.
- **Interface de gestion des stocks** : modification par lot (*batch update*), création et suppression sécurisée de produits.
- **Statistiques & Exports** :
  - Chiffre d'affaires en temps réel (journée et mois en cours).
  - Exportation complète des ventes en **CSV / Excel** (avec BOM UTF-8) selon des filtres de date (*Aujourd'hui*, *7 jours*, *30 jours*, *Tout l'historique*).

### 👥 Gestion des Rôles & Accès (RBAC)
- Hiérarchie stricte des privilèges :
  1. **Développeur (ID 0)** : Accès technique total et administration système.
  2. **Administrateur (ID 1)** : Gestion intégrale (utilisateurs, événements, budget, produits, archivage).
  3. **Vice-Président (ID 2)** : Organisation (création d'événements, suivi et assignation de tâches).
  4. **Chargé de mission (ID 3)** : Consultation et mise à jour opérationnelle de ses tâches.

---

## 🛠 Architecture & Stack Technique

- **Backend** : PHP 8.2+ orienté objet (architecture MVC modulaire, requêtes préparées PDO, typage strict).
- **Base de données** : MySQL 8.0+ / MariaDB 10.11+ (moteur InnoDB, charset `utf8mb4_unicode_ci`).
- **Frontend** : HTML5 sémantique, CSS3 moderne (variables CSS, Glassmorphism, animations fluides), JavaScript Vanilla ES6+ sans dépendances externes lourdes (Fetch API asynchrone).
- **Icônes & Typographies** : FontAwesome 6, Google Fonts (*Outfit* & *Inter*).
- **Conteneurisation** : Docker & Docker Compose (`php:8.2-apache` + `mariadb:10.11`).

---

## 📋 Prérequis

- **Avec Docker** :
  - [Docker Engine](https://docs.docker.com/engine/install/) (>= 20.10)
  - [Docker Compose](https://docs.docker.com/compose/install/) (>= 2.0)
- **Sans Docker (Serveur classique / Plesk / LAMP / WAMP)** :
  - PHP 8.2 ou supérieur avec extensions : `pdo`, `pdo_mysql`, `openssl`, `mbstring`, `json`.
  - Serveur web Apache avec module `mod_rewrite` et `mod_headers` activés (`.htaccess` supporté).
  - Serveur MySQL 8.0+ ou MariaDB 10.4+.

---

## 🚀 Installation Rapide (Docker)

1. **Cloner le dépôt :**
   ```bash
   git clone https://github.com/nayruforest/ASER_TASK.git
   cd ASER_TASK
   ```

2. **Préparer la configuration Docker :**
   Copiez le fichier d'exemple pour composer :
   ```bash
   cp docker-compose.exemple.yml docker-compose.yml
   ```
   Renseignez les mots de passe de votre choix dans `docker-compose.yml` (ou utilisez les valeurs par défaut pour un test local).

3. **Démarrer les conteneurs :**
   ```bash
   docker compose up -d
   ```
   *La base de données s'initialise automatiquement avec le schéma et les jeux de données de démonstration depuis `database/schema.sql`.*

4. **Accéder à l'application :**
   Ouvrez votre navigateur sur [http://localhost:8080](http://localhost:8080).

---

## 🌐 Installation Manuelle (Serveur Web / Plesk)

1. **Déployer les fichiers** à la racine de votre hébergement web (`public_html`, `httpdocs` ou `/var/www/html`).

2. **Créer la base de données et importer le schéma :**
   Créez une base de données MySQL en UTF-8 (`utf8mb4`) puis importez le fichier :
   ```bash
   mysql -u utilisateur -p nom_de_base < database/schema.sql
   ```

3. **Configurer les variables d'environnement :**
   Copiez `.exemple.env` vers `.env` (ou `config/config.exemple.php` vers `config/config.php`) et complétez les accès :
   ```ini
   # Base de données
   DB_HOST=localhost
   DB_NAME=votre_base
   DB_USER=votre_utilisateur
   DB_PASS=votre_mot_de_passe

   # URL publique de l'application
   APP_URL=https://votre-domaine.org

   # Messagerie SMTP
   MAIL_DRIVER=smtp
   MAIL_FROM=contact@votre-domaine.org
   MAIL_FROM_NAME="ASER Task"
   SMTP_HOST=smtp.votre-domaine.org
   SMTP_PORT=587
   SMTP_USER=contact@votre-domaine.org
   SMTP_PASS=mot_de_passe_boite_mail
   SMTP_SECURE=tls
   ```

4. **Droits d'écriture :**
   Assurez-vous que le serveur web dispose des droits d'écriture sur le dossier `sessions/` :
   ```bash
   chmod 700 sessions/
   ```

---

## 🔑 Comptes de Démonstration & Rôles

Le fichier `database/schema.sql` pré-installe des utilisateurs de démonstration :

| Rôle | E-mail | Mot de passe par défaut |
| :--- | :--- | :--- |
| **Administrateur** | `admin@aser.org` | `password123` |
| **Vice-Président** | `responsable@aser.org` | `password123` |
| **Chargé de mission** | `cm@aser.org` | `password123` |

> ⚠️ **Sécurité** : Lors de la première connexion, l'application impose le renouvellement obligatoire du mot de passe (`must_change_password`). En environnement de production, modifiez immédiatement ces comptes ou supprimez-les.

---

## ✉️ Configuration de la Messagerie (SMTP)

L'application intègre un service de messagerie (`Src\Services\MailService`) avec support direct des sockets sécurisés SMTP (SSL/TLS avec authentification AUTH LOGIN).

Pour garantir une délivrabilité optimale et éviter que les notifications d'assignation de tâche ou de réinitialisation de mot de passe ne soient classées en **spam** (notamment chez Gmail, Microsoft et iCloud) :
- Utilisez une boîte mail issue de votre propre nom de domaine configurée sur votre hébergeur (ex: Plesk).
- Assurez-vous d'avoir configuré vos enregistrements DNS :
  - **SPF** : `v=spf1 a mx ip4:VOTRE_IP ~all`
  - **DKIM** : Clé activée sur le serveur mail Plesk.
  - **DMARC** : `v=DMARC1; p=quarantine;`

---

## 📁 Arborescence du Projet

```text
ASER_TASK/
├── config/
│   ├── config.php                  # Configuration globale (chargement .env, constantes)
│   └── config.exemple.php          # Gabarit d'exemple
├── css/
│   ├── style.css                   # Feuilles de style principales (Dashboard, Auth, Modals)
│   └── pos.css                     # Feuilles de style dédiées au Point de Vente (Dark mode)
├── database/
│   └── schema.sql                  # Schéma de BDD relationnelle et données initiales
├── js/
│   ├── app.js                      # Interactions UI globales, modales et formulaires
│   ├── pos.js                      # Moteur de caisse, panier, édition de vente, websocket/fetch
│   └── pos_stock.js                # Gestion dynamique et édition en lot des stocks
├── sessions/                       # Répertoire isolé pour les sessions PHP persistantes
│   └── .htaccess                   # Protection : accès web interdit (Require all denied)
├── src/
│   ├── Controllers/
│   │   ├── AuthController.php      # Authentification, sessions, permissions RBAC, CSRF
│   │   ├── EventController.php     # Gestion des événements et budgets
│   │   ├── PosController.php       # Point de vente, checkout, stocks, export CSV
│   │   ├── TaskController.php      # Tâches, sous-tâches, assignations, notifications
│   │   └── UserController.php      # Gestion des membres et des pôles
│   ├── Database/
│   │   └── DB.php                  # Singleton PDO (connexion MySQL sécurisée)
│   ├── Models/
│   │   ├── Event.php               # Modèle Événements
│   │   ├── PasswordReset.php       # Modèle Jeton de réinitialisation
│   │   ├── Pole.php                # Modèle Pôles associatifs
│   │   ├── Product.php             # Modèle Produits & Stocks POS
│   │   ├── Sale.php                # Modèle Ventes et items vendus
│   │   ├── Task.php                # Modèle Tâches hiérarchiques
│   │   └── User.php                # Modèle Utilisateurs
│   ├── Services/
│   │   ├── MailService.php         # Client SMTP natif robuste et modèles de courriels HTML
│   │   └── RateLimiter.php         # Protection anti-bruteforce (limiteur de requêtes)
│   └── Views/
│       ├── layout.php              # Gabarit HTML principal (Header, Nav, Scripts)
│       ├── dashboard.php           # Tableau de bord des événements et tâches
│       ├── pos.php                 # Interface Caisse POS
│       ├── pos_stock.php           # Interface Gestion des stocks
│       ├── login.php               # Page de connexion
│       ├── forgot_password.php     # Demande de réinitialisation
│       ├── reset_password.php      # Nouveau mot de passe
│       └── change_password.php     # Changement forcé de mot de passe
├── .htaccess                       # Règles Apache (redirections, sécurité, headers HTTP)
├── .exemple.env                    # Gabarit des variables d'environnement
├── Dockerfile                      # Image Docker PHP 8.2 Apache
├── docker-compose.yml              # Orchestration multi-conteneurs (App + BDD)
├── index.php                       # Front Controller unique (Routeur principal)
├── LICENSE                         # Licence GNU GPLv3
└── README.md                       # Documentation du projet
```

---

## 🔒 Sécurité & Robustesse

- **Protection CSRF** : Tous les formulaires et appels API POST intègrent une vérification stricte par jeton cryptographique (`X-CSRF-Token`).
- **Sessions Pérennes et Sécurisées** :
  - Durée de session persistante jusqu'à déconnexion manuelle explicite.
  - Stockage isolé dans le dossier local `sessions/` interdisant la purge prématurée par le ramasse-miettes cron du système d'exploitation (`phpsessionclean`).
  - Attributs `HttpOnly`, `SameSite=Lax` et `Secure` (activé automatiquement en HTTPS).
- **Protection contre les attaques par force brute** : Rate-limiting temporisé sur la route d'authentification (`RateLimiter`).
- **Injections SQL & XSS** :
  - 100% des requêtes vers la base de données utilisent des déclarations préparées PDO avec typage strict.
  - Échappement systématique des sorties (`htmlspecialchars`) côté vue et échappement sécurisé côté JavaScript.
- **Protection Serveur Apache** :
  - Désactivation du listing des répertoires (`Options -Indexes`).
  - Blocage HTTP 403 strict sur les fichiers sensibles (`.env`, `.sql`, `.log`, `.git`, `.md`, `Dockerfile`).
  - Interdiction de l'accès direct aux dossiers applicatifs internes (`config`, `database`, `src`, `sessions`).
  - En-têtes HTTP de sécurité intégrés (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`).
- **Cache-Busting automatique** : Les fichiers d'assets statiques (JS, CSS) sont versionnés dynamiquement via `?v=timestamp` pour forcer la mise à jour immédiate côté client après tout déploiement en production.

---

## 📄 Licence

Ce projet est distribué sous la licence **GNU General Public License v3.0 (GPLv3)**.

Vous êtes libre de copier, distribuer, modifier et exécuter ce logiciel, à condition que toute modification ou œuvre dérivée soit également distribuée sous la licence GPLv3 avec accès au code source. Pour plus d'informations, consultez le fichier [LICENSE](LICENSE) ou [gnu.org/licenses/gpl-3.0.html](https://www.gnu.org/licenses/gpl-3.0.html).

---

*Développé avec ❤️ pour l'association ASER.*

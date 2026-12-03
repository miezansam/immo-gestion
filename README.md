# ImmoGestion 🏢
![Laravel](https://img.shields.io/badge/Laravel-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-777BB4?logo=php&logoColor=white)
![Blade](https://img.shields.io/badge/Blade-Templating-red)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-06B6D4?logo=tailwindcss&logoColor=white)
![Vite](https://img.shields.io/badge/Vite-Build_Tool-646CFF?logo=vite&logoColor=white)
![PHPUnit](https://img.shields.io/badge/PHPUnit-Testing-3776AB)

**ImmoGestion** est une application web de gestion locative développée avec **Laravel**, pensée pour le contexte immobilier ivoirien (Cocody, Plateau, etc.). Elle permet aux propriétaires et gestionnaires de biens de centraliser le suivi de leur parc immobilier, l'encaissement des loyers et la gestion de la maintenance sur une plateforme unique et sécurisée.

🔗 **Démo en ligne :** [immo-gestion-production.up.railway.app](https://immo-gestion-production.up.railway.app/)

---

## ✨ Fonctionnalités

- **Parc immobilier** : Enregistrement des villas, appartements et bureaux, avec suivi du statut en temps réel (disponible / occupé).
- **Loyers & quittances** : Encaissement d'un mois, d'acomptes ou de plusieurs mois d'avance (espèces, Mobile Money, virement, chèque). Quittance PDF numérotée dès qu'un loyer est soldé.
- **Baux** : Contrat PDF, reconduction tacite et expiration automatiques, statut du bien synchronisé.
- **Maintenance** : Suivi des pannes et interventions techniques pour ne plus laisser un incident sans réponse.
- **Authentification** : Connexion et inscription sécurisées pour les utilisateurs (propriétaires / gestionnaires).

---

## 🛠️ Stack technique

- **Backend :** Laravel 12 (PHP ^8.2)
- **Authentification :** Laravel Breeze
- **Frontend :** Blade + Tailwind CSS + Vite
- **Génération PDF :** barryvdh/laravel-dompdf (quittances de loyer)
- **Tests :** PHPUnit / Pest-ready, Faker pour les seeders
- **Outils dev :** Laravel Pint (style de code), Laravel Sail, Laravel Pail (logs)
- **Déploiement :** [Railway](https://railway.app/) (build via Nixpacks)

---

## 🚀 Installation

### Prérequis

- PHP >= 8.1
- Composer
- Node.js & NPM
- Une base de données (MySQL/PostgreSQL)

### Étapes

```bash
# Cloner le dépôt
git clone https://github.com/miezansam/immo-gestion.git
cd immo-gestion

# Installation complète (composer + .env + clé + migrations + npm)
composer run setup
```

Ou étape par étape :

```bash
composer install
cp .env.example .env
php artisan key:generate
# Configurer la base de données dans .env (DB_DATABASE, DB_USERNAME, DB_PASSWORD)
php artisan migrate
npm install
npm run build
```

### Lancer le projet en développement

```bash
composer run dev
```

Cette commande démarre en parallèle le serveur Laravel, la queue, les logs (`artisan pail`) et Vite. L'application sera accessible sur `http://localhost:8000`.

### Compte administrateur

Le seeder crée le compte administrateur à partir des variables d'environnement (aucun mot de passe n'est versionné) :

```bash
# .env
ADMIN_EMAIL=admin@immogestion.ci
ADMIN_PASSWORD=un-mot-de-passe-solide
php artisan db:seed
```

Sans `ADMIN_PASSWORD`, un mot de passe aléatoire est généré et affiché une seule fois.

### Tâches planifiées

`php artisan contrats:actualiser` renouvelle les baux à tacite reconduction et clôture les baux arrivés à terme (le bien redevient disponible). La commande est planifiée chaque nuit à 1 h ; en local, lancez `php artisan schedule:work`.

### Interface

Les styles sont compilés par Vite (Tailwind, Alpine.js, SweetAlert2) : `npm run dev` en développement, `npm run build` avant un déploiement.

### Lancer les tests

```bash
composer run test
```

---

## 📦 Déploiement

Le projet est déployé sur **Railway**, avec un build configuré via `nixpacks.toml`. Pour déployer ta propre instance :

1. Crée un nouveau projet sur [Railway](https://railway.app/).
2. Connecte ton dépôt GitHub.
3. Ajoute les variables d'environnement nécessaires (`APP_KEY`, `APP_URL`, `DB_*`, etc.).
4. Railway détecte `nixpacks.toml` et build/déploie automatiquement à chaque push sur `master`.

---

## 👤 Auteur

Développé par **Miézan Sam** dans le cadre d'un projet personnel de gestion locative.

---

# API des infractions de Formule 1

API JSON sécurisée par JWT (Symfony 7.4) pour gérer les pénalités (en points) et les amendes (en euros)
infligées aux pilotes et aux écuries lors d'une compétition de Formule 1.

## Membres du groupe

- Gabriel QUÉRO
- Thibaut MINARD

## Prérequis

- PHP 8.2 ou plus, avec les extensions `pdo_mysql`, `intl` et `openssl`
- Composer
- Symfony CLI (pour le serveur local)
- MySQL ou MariaDB (par exemple celui de XAMPP)

## Installation

```bash
git clone https://github.com/gabqo75/conception-backend.git
cd conception-backend
composer install
```

Par défaut, l'application se connecte à MySQL avec l'utilisateur `root` sans mot de passe (réglage de XAMPP),
sur la base `f1_infractions`. Pour une autre configuration, créez un fichier `.env.local` :

```
DATABASE_URL="mysql://utilisateur:motdepasse@127.0.0.1:3306/f1_infractions?serverVersion=10.4.28-MariaDB&charset=utf8mb4"
```

Puis créez la base, les tables, les données de test et les clés JWT :

```bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate -n
php bin/console doctrine:fixtures:load -n
php bin/console lexik:jwt:generate-keypair
```

Lancez le serveur :

```bash
symfony serve
```

L'API est disponible sur `http://127.0.0.1:8000/api`.

## Comptes de test (fixtures)

| Email | Mot de passe | Rôle |
|---|---|---|
| admin@f1.test | admin123 | ROLE_ADMIN (peut distribuer des infractions) |
| user@f1.test | user123 | ROLE_USER |

Les fixtures créent aussi 5 écuries (chacune avec un moteur) et 3 pilotes par écurie (2 titulaires, 1 réserviste).

## Authentification

1. Récupérez un jeton :

```http
POST /api/login
Content-Type: application/json

{"email": "admin@f1.test", "password": "admin123"}
```

Réponse : `{"token": "eyJ..."}`

2. Envoyez-le dans chaque requête suivante, dans l'en-tête :

```
Authorization: Bearer eyJ...
```

Toutes les routes `/api` (sauf `/api/login`) exigent un jeton valide, sinon la réponse est `401`.

## Routes

| Méthode | Route | Rôle | Description |
|---|---|---|---|
| POST | `/api/login` | Public | Connexion, renvoie un jeton JWT |
| GET | `/api/drivers/starters` | Connecté | Pilotes titulaires (non suspendus) avec leur écurie |
| PATCH | `/api/teams/{id}/drivers` | Connecté | Modifie les pilotes d'une écurie |
| GET | `/api/infractions` | Connecté | Liste les infractions, avec filtres |
| POST | `/api/infractions` | ADMIN | Inflige une amende et/ou une pénalité |

### PATCH `/api/teams/{id}/drivers`

```json
{"drivers": [{"id": 5, "isStarter": false}, {"id": 6, "isStarter": true, "firstName": "Antonio"}]}
```

Seul `id` est obligatoire. Champs modifiables : `firstName`, `lastName`, `isStarter`, `startedAt` (AAAA-MM-JJ).
Un pilote d'une autre écurie est transféré dans celle-ci.
Règles : 3 pilotes maximum par écurie, dont 2 titulaires maximum (sinon `422`).

### GET `/api/infractions`

Filtres facultatifs, combinables :

- `?team=1` : infractions de l'écurie et de ses pilotes
- `?driver=2` : infractions d'un pilote
- `?date=2026-05-24` : infractions d'une date

### POST `/api/infractions` (ROLE_ADMIN)

```json
{
  "driverId": 1,
  "raceName": "GP Monaco",
  "description": "Collision avec un autre pilote",
  "occurredAt": "2026-05-24",
  "fineAmount": 2500,
  "penaltyPoints": 3
}
```

- Viser **soit** un pilote (`driverId`), **soit** une écurie (`teamId`).
- Donner une amende (`fineAmount`, en euros) **et/ou** une pénalité (`penaltyPoints`, de 1 à 12).
- Une écurie ne peut recevoir que des amendes : les points sont retirés d'une licence de pilote.
- Un pilote ne peut pas cumuler plus de 12 points d'infraction : une pénalité supérieure aux points
  restants sur sa licence est refusée (`422`).

À l'ajout d'une infraction, le service `HandleLicense` (`src/Service`) retire les points de la licence du pilote
(sans descendre sous 0) et le passe en statut `suspendu` s'il lui reste moins de 1 point.

## Codes HTTP

| Code | Signification |
|---|---|
| 200 / 201 | Succès / ressource créée |
| 400 | JSON invalide, mauvais type de champ ou filtre invalide |
| 401 | Jeton absent ou invalide, ou identifiants incorrects |
| 403 | Rôle insuffisant (infraction sans ROLE_ADMIN) |
| 404 | Écurie, pilote ou route introuvable |
| 405 | Méthode HTTP non autorisée sur la route |
| 422 | Données refusées par la validation (détail dans `errors`) |
| 500 | Erreur interne (message générique, détail dans `var/log`) |

Les erreurs ne renvoient jamais d'informations techniques : le détail est écrit dans les logs (`var/log/dev.log`).

## Choix d'interprétation du sujet

- « Titulaires de la saison » : les pilotes titulaires non suspendus.
- Un pilote a un rôle (titulaire ou réserviste) et un statut (actif ou suspendu), stockés séparément.
- « Impossible de dépasser 12 points d'infraction » : un pilote ne cumule jamais plus de 12 points
  (la taille de sa licence). Une pénalité ne peut donc pas dépasser les points qui lui restent.
- Un moteur est une marque (entité `Engine`) que plusieurs écuries peuvent partager.

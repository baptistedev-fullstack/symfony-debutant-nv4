# Symfony Debutant Nv4 : inscription à un événement

Quatrième niveau du parcours de formation Symfony. Le projet gère les inscriptions à une soirée : une page d'accueil avec les places restantes, un formulaire d'inscription, une page de confirmation avec une référence, et un formulaire d'annulation.

Le but n'est pas la soirée elle-même, mais de comprendre comment une application Symfony **reçoit une saisie** : **les formulaires et la validation**. Vous y verrez ce qui arrive vraiment du navigateur, comment chaque valeur est convertie puis vérifiée, et ce qui se passe quand deux personnes demandent la dernière place en même temps.

Ce dépôt se lit : le code d'un côté, la documentation de l'autre. Commencez par [le guide de formation](docs/formations/index.md).

## Prérequis

- Avoir suivi le [niveau précédent](https://github.com/baptistedev-fullstack/symfony-debutant-nv3) : Doctrine, les migrations et les tests avec une base ne sont pas réexpliqués ici, pas plus que les services, la configuration, les routes et Twig des deux premiers niveaux.
- Docker avec Docker Compose : c'est tout ce qu'il faut pour lancer le site et sa base de données.
- Pour travailler hors de Docker : PHP 8.5.12 ou plus avec les extensions `intl`, `pdo_pgsql` et `pdo_sqlite`, Composer, et le [Symfony CLI](https://symfony.com/download), qui trouve la base lancée par Docker.

## Démarrage

```bash
docker compose up -d --build --wait
docker compose exec app php bin/console doctrine:migrations:migrate
```

La première commande construit l'image et démarre deux conteneurs : `app`, le site, et `database`, PostgreSQL 16. `--wait` attend que les deux soient prêts, ce qui prend une trentaine de secondes une fois l'image construite. La seconde crée la table `registration` ; elle demande une confirmation, à laquelle on répond `yes`.

Ouvrez ensuite <http://localhost:8080>. Le site et la base ne sont accessibles que depuis votre machine.

Pour lancer les tests puis tout arrêter :

```bash
docker compose exec app php bin/phpunit
docker compose down -v
```

Les tests utilisent une base SQLite à part : ils n'effacent pas vos inscriptions. `docker compose down -v`, en revanche, supprime aussi le volume de PostgreSQL, donc toutes les inscriptions.

Hors de Docker, avec la base seule :

```bash
composer install
docker compose up -d --wait database
symfony console doctrine:migrations:migrate
symfony serve
```

L'image Docker de ce dépôt sert uniquement au développement local : elle ne doit être ni exposée ni publiée, et le mot de passe de la base, `!ChangeMe!`, est une valeur d'exemple publique. La production arrive à Junior++Nv5. Les raisons sont dans [docs/docker.md](docs/docker.md).

## Ce que fait le site

| URL | Méthode | Résultat |
|---|---|---|
| `/` | `GET` | L'événement, sa date, les places restantes et la date de clôture |
| `/inscription` | `GET`, `POST` | Le formulaire d'inscription, puis l'enregistrement |
| `/inscription/{reference}` | `GET` | La confirmation, avec la référence de l'inscription |
| `/annulation` | `GET`, `POST` | Le formulaire d'annulation, puis la suppression |

L'événement s'appelle `Soirée Symfony`. Il a lieu le 14 juin 2030 à 18 h 30, et les inscriptions ferment le 13 juin 2030 à 23 h 59. Ces valeurs sont dans [config/services.yaml](config/services.yaml). Le nombre de places, 50, est la variable `APP_EVENT_CAPACITY` de [.env](.env). Avec Docker, Compose copie cette valeur quand il crée le conteneur `app` : après l'avoir changée, lancez `docker compose up -d --wait app` pour que le site la lise.

Les règles de saisie de l'inscription :

| Champ | Règle | Message en cas d'erreur |
|---|---|---|
| Nom complet | Obligatoire, de 2 à 100 caractères | `Indiquez votre nom.` ou `Le nom doit contenir entre 2 et 100 caractères.` |
| Adresse email | Obligatoire, valide, 180 caractères au plus | `Indiquez votre adresse email.` ou `Cette adresse email n'est pas valide.` |
| Adresse email | Une seule inscription par adresse | `Cette adresse est déjà inscrite.` |
| Téléphone | Facultatif, numéro français | `Ce numéro de téléphone n'est pas valide.` |
| Tarif | Normal ou étudiant | `Choisissez un tarif.` |
| Numéro de carte étudiante | Obligatoire au tarif étudiant seulement, de 8 à 12 lettres majuscules ou chiffres | `Indiquez votre numéro de carte étudiante.` ou `Le numéro contient 8 à 12 lettres majuscules ou chiffres.` |
| Nombre d'accompagnants | Un nombre entier de 0 à 3 | `Choisissez un nombre entre 0 et 3.` |
| Nombre d'accompagnants | Dans la limite des places restantes | `L'événement est complet.` ou `Il ne reste que 1 place(s).` |
| Commentaire | Facultatif, 500 caractères au plus | `Le commentaire ne doit pas dépasser 500 caractères.` |
| Conditions | À accepter | `Vous devez accepter les conditions.` |

Une saisie refusée réaffiche le formulaire avec un statut 422, et les valeurs déjà tapées restent en place. Après la clôture, la page d'inscription affiche `Les inscriptions sont closes.` : avec un statut 200 pour une visite, 403 pour un envoi. Une référence inconnue ou mal écrite, comme `/inscription/abc`, donne une 404.

Pour annuler, il faut la référence **et** l'adresse email. L'annulation reste possible après la clôture.

## Limites connues

Elles sont assumées à ce niveau :

- Aucun email n'est envoyé : la référence n'apparaît que sur la page de confirmation. Les emails arrivent en Junior-Nv3.
- L'adresse email n'est pas vérifiée : on peut inscrire celle d'une autre personne.
- `Cette adresse est déjà inscrite.` révèle qu'une adresse est inscrite. Voir [la fiche 7](docs/formations/07-concurrence-et-donnees-personnelles.md).
- Le verrou qui protège la dernière place ne vaut que pour un seul serveur. Voir [la même fiche](docs/formations/07-concurrence-et-donnees-personnelles.md).
- Un double clic sur « M'inscrire » envoie deux fois le formulaire : le premier envoi inscrit, le second reçoit `Cette adresse est déjà inscrite.`, et le navigateur affiche souvent ce dernier message. La personne est inscrite mais ne voit pas sa référence. Le verrou ne change rien à cela, et l'annulation a le même défaut. Voir [la même fiche](docs/formations/07-concurrence-et-donnees-personnelles.md#le-double-clic-sur-le-bouton-dinscription).
- Rien ne limite le nombre d'envois par visiteur. La limitation de débit arrive en Junior++Nv2.
- Les tests tournent sur SQLite, pas sur PostgreSQL : la migration et les envois simultanés sont vérifiés par la CI seulement.

## Documentation

| Document | Contenu |
|---|---|
| [docs/formations/index.md](docs/formations/index.md) | Ordre de lecture et parcours du code |
| [docs/base-de-donnees.md](docs/base-de-donnees.md) | La table `registration` en diagramme, et les commandes pour inspecter la base |
| [docs/arborescence.md](docs/arborescence.md) | Chaque dossier et fichier du projet |
| [docs/versions.md](docs/versions.md) | PHP, Symfony, FrankenPHP, PostgreSQL et chaque paquet |
| [docs/docker.md](docs/docker.md) | Chaque ligne de `Dockerfile`, `compose.yaml`, `compose.override.yaml` et `.dockerignore` |
| [docs/ci-cd.md](docs/ci-cd.md) | Chaque job et chaque étape de la CI, dont le test des inscriptions simultanées |

## Navigation dans le parcours

- Niveau précédent : [symfony-debutant-nv3](https://github.com/baptistedev-fullstack/symfony-debutant-nv3).
- Niveau suivant : [symfony-debutant-nv5](https://github.com/baptistedev-fullstack/symfony-debutant-nv5) (à venir).

## Licence

MIT, voir [LICENSE](LICENSE).

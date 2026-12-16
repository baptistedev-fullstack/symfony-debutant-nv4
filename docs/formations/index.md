# Guide de formation : Debutant Nv4

Ce guide accompagne la lecture du code. Vous n'avez rien à écrire : ouvrez chaque fiche à côté des fichiers qu'elle cite et suivez les liens.

## Ce que vous saurez expliquer à la fin

- Ce qui se passe entre le clic sur un bouton et la réponse du serveur.
- Comment Symfony choisit un type de champ, et pourquoi il ne faut pas toujours le laisser faire.
- Pourquoi la saisie et l'inscription enregistrée sont deux classes différentes.
- Comment une règle dépend d'un autre champ, s'applique après les autres, ou s'écrit sur mesure.
- Comment une valeur passe de l'écran à la base, et ce qu'un octet inattendu peut provoquer.
- Comment un formulaire tient dans une seule classe, et ce que ce choix change pour le jeton CSRF.
- Pourquoi deux personnes ne peuvent pas prendre la même place, comment le prouver, et ce que chaque message d'erreur révèle.

## Ordre de lecture

Chaque fiche suit le même plan : ce que c'est, pourquoi ça existe, où le voir dans ce projet, comment lire ce code, les commandes officielles utilisées, à retenir.

| Ordre | Fiche | Question à laquelle elle répond |
|---|---|---|
| 1 | [Le cycle de vie d'un formulaire](01-cycle-de-vie-dun-formulaire.md) | Que se passe-t-il entre l'envoi et la réponse ? |
| 2 | [Les types de champs](02-types-de-champs.md) | Comment décrire un champ, et l'afficher ? |
| 3 | [L'objet de saisie et l'entité](03-objet-de-saisie-et-entite.md) | Pourquoi deux classes pour une inscription ? |
| 4 | [La validation](04-validation.md) | Comment refuser une saisie, avec un seul message clair ? |
| 5 | [Transformateurs et types sur mesure](05-transformateurs-et-types-sur-mesure.md) | Comment un texte devient-il une valeur propre ? |
| 6 | [Un formulaire décrit par des attributs](06-formulaire-par-attributs.md) | Peut-on se passer de la classe de formulaire ? |
| 7 | [Concurrence et données personnelles](07-concurrence-et-donnees-personnelles.md) | Que se passe-t-il quand deux personnes envoient en même temps ? |

La fiche 7 contient la meilleure leçon de ce niveau : un test qui passait par chance, alors que la protection avait été retirée. Ne la sautez pas.

Puis trois documents de référence, à lire une fois et à rouvrir au besoin :

- [La base de données](../base-de-donnees.md) : la table `registration` en diagramme, et les commandes pour l'inspecter.
- [Docker](../docker.md) : comment le site et PostgreSQL tournent dans deux conteneurs.
- [CI/CD](../ci-cd.md) : ce que GitHub vérifie à chaque changement.

Deux autres servent de carte : [l'arborescence](../arborescence.md) et [les versions](../versions.md).

## Déjà vu aux niveaux précédents

Ces sujets ne sont pas réexpliqués ici. Rouvrez la fiche correspondante si un point vous échappe.

| Sujet | Fiche | Ce qui sert dans ce niveau |
|---|---|---|
| HTTP et la requête | [Nv1 : 01-http-et-requete.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/01-http-et-requete.md) | Le contrôleur frontal, les méthodes et les statuts HTTP |
| Composer et Flex | [Nv1 : 02-composer-et-flex.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/02-composer-et-flex.md) | Les recettes, qui ont écrit `form.yaml` et `lock.yaml` |
| Le routage | [Nv1 : 03-routage.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/03-routage.md) | `#[Route]`, l'exigence sur `{reference}`, `path()` |
| Les contrôleurs | [Nv1 : 04-controleurs.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/04-controleurs.md) | `AbstractController`, `render()`, `createNotFoundException()` |
| Twig | [Nv1 : 05-twig.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/05-twig.md) | L'héritage, les blocs, l'échappement |
| Configuration et environnements | [Nv1 : 06-configuration-et-environnements.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/06-configuration-et-environnements.md) | L'ordre des fichiers `.env`, les fichiers YAML |
| Les tests fonctionnels | [Nv1 : 07-tests.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/07-tests.md) | `WebTestCase`, les fournisseurs de données |
| Git | [Nv1 : 08-git.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/08-git.md) | Les commits, les branches et leur nommage |
| Les services et l'injection | [Nv2 : 02-injection-de-dependances.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv2/blob/main/docs/formations/02-injection-de-dependances.md) | `EventInfo`, reçu par les contrôleurs et par le validateur |
| La configuration | [Nv2 : 04-configuration.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv2/blob/main/docs/formations/04-configuration.md) | Les paramètres de l'événement et `%env(int:APP_EVENT_CAPACITY)%` |
| Tests unitaires et conteneur | [Nv2 : 07-tests-unitaires-et-doublures.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv2/blob/main/docs/formations/07-tests-unitaires-et-doublures.md) | `TestCase` pour un transformateur, `KernelTestCase` pour le Validator |
| L'ORM et les entités | [Nv3 : 01-orm-et-entites.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/01-orm-et-entites.md) | Les attributs `#[ORM\...]` de `Registration` |
| La connexion à la base | [Nv3 : 02-connexion-et-postgresql.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/02-connexion-et-postgresql.md) | `DATABASE_URL`, et pourquoi utiliser `symfony console` |
| Les migrations | [Nv3 : 03-migrations.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/03-migrations.md) | La création de la table `registration` |
| L'EntityManager et le dépôt | [Nv3 : 04-entity-manager-et-repository.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/04-entity-manager-et-repository.md) | `persist()`, `remove()`, `flush()` et le QueryBuilder |
| Redirection et messages flash | [Nv3 : 05-crud-genere.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/05-crud-genere.md) | Le 303, et `Votre inscription est annulée.` |
| Validation, CSRF et échappement | [Nv3 : 06-validation-et-csrf.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/06-validation-et-csrf.md) | Les contraintes simples, le 422, les deux sortes de jetons |
| Les tests avec une base | [Nv3 : 07-tests-avec-base-de-donnees.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/07-tests-avec-base-de-donnees.md) | SQLite, `ResetDatabaseTrait` et le piège de `$_ENV` |

Ce niveau va plus loin sur trois de ces sujets : les formulaires, aperçus au niveau 3 ; la validation, avec des règles conditionnelles, ordonnées et sur mesure ; le jeton CSRF, dont les deux sortes apparaissent ici sans qu'on l'ait demandé.

## Parcours du code conseillé

Suivez une vraie requête, l'envoi du formulaire `POST /inscription`, fichier par fichier, jusqu'à la ligne en base, puis jusqu'à la page de confirmation.

| Étape | Fichier | Ce qu'il faut y regarder |
|---|---|---|
| 1 | [public/index.php](../../public/index.php) | Le point d'entrée unique : il crée le Kernel |
| 2 | [src/Controller/RegistrationController.php](../../src/Controller/RegistrationController.php) | La route `app_registration_new` accepte `POST` |
| 3 | [config/packages/lock.yaml](../../config/packages/lock.yaml) | `#[Lock]` prend le verrou `event-registration` avant l'action ; les autres envois attendent |
| 4 | [src/Event/EventInfo.php](../../src/Event/EventInfo.php) | `isClosed()` compare l'heure à la clôture, lue dans [config/services.yaml](../../config/services.yaml) |
| 5 | [src/Form/RegistrationType.php](../../src/Form/RegistrationType.php) | `createForm()` assemble les huit champs autour d'un `RegistrationData` neuf |
| 6 | [config/packages/form.yaml](../../config/packages/form.yaml) | `handleRequest()` contrôle d'abord le jeton `submit`, par l'origine de la requête |
| 7 | [src/Form/PhoneTransformer.php](../../src/Form/PhoneTransformer.php), [src/Form/PlainTextTransformer.php](../../src/Form/PlainTextTransformer.php) et [src/Form/StrictIntegerTransformer.php](../../src/Form/StrictIntegerTransformer.php) | Chaque texte reçu est filtré ou converti |
| 8 | [src/Registration/RegistrationData.php](../../src/Registration/RegistrationData.php) | Les valeurs sont écrites ; les _hooks_ nettoient le nom et l'email, puis le premier groupe de contraintes est évalué |
| 9 | [src/Validator/SeatsAvailableValidator.php](../../src/Validator/SeatsAvailableValidator.php) | Le groupe `Database` vient ensuite, avec `UniqueEntity` : reste-t-il assez de places ? |
| 10 | [src/Repository/RegistrationRepository.php](../../src/Repository/RegistrationRepository.php) | `countTakenSeats()` additionne les inscrits et leurs accompagnants |
| 11 | [src/Entity/Registration.php](../../src/Entity/Registration.php) | `fromData()` crée l'entité, tire la référence au hasard et écarte une carte inutile |
| 12 | [src/Migrations/Version20261215203112.php](../../src/Migrations/Version20261215203112.php) | `flush()` envoie l'`INSERT` dans la table `registration`, avec ses deux index uniques |
| 13 | [src/Controller/RegistrationController.php](../../src/Controller/RegistrationController.php) | `redirectToRoute()` répond 303, puis le verrou est rendu |
| 14 | [src/Controller/RegistrationController.php](../../src/Controller/RegistrationController.php) | Le navigateur suit avec un `GET` ; `show()` cherche l'inscription par sa référence |
| 15 | [templates/registration/show.html.twig](../../templates/registration/show.html.twig) | La confirmation, sans email ni téléphone |
| 16 | [tests/Controller/RegistrationControllerTest.php](../../tests/Controller/RegistrationControllerTest.php) | `testValidRegistrationIsSaved()` rejoue tout ce parcours, sur SQLite |

Refaites ensuite le parcours avec un nom vide. À l'étape 8, le premier groupe échoue : les étapes 9 et 10 n'ont pas lieu, `isValid()` répond non, et `render()` réaffiche [templates/registration/new.html.twig](../../templates/registration/new.html.twig) avec un statut 422, mis en forme par [templates/form/theme.html.twig](../../templates/form/theme.html.twig).

## Pour essayer

Rien de tout cela n'est obligatoire, mais voir le site tourner aide à lire le code.

```bash
docker compose up -d --build --wait
docker compose exec app php bin/console doctrine:migrations:migrate
docker compose exec app php bin/console debug:router
docker compose exec database psql -U app -d app -c 'SELECT * FROM registration'
docker compose exec app php bin/phpunit
docker compose down -v
```

Le site répond sur <http://localhost:8080>. Quelques essais utiles :

- Envoyez le formulaire avec une carte étudiante mal écrite, et regardez le statut 422 dans l'onglet réseau du navigateur.
- Inscrivez-vous deux fois, la seconde avec l'adresse en majuscules.
- Choisissez le tarif étudiant avec une carte valide, revenez au tarif normal, envoyez, puis relancez la requête `psql` : la colonne `student_card` est vide.
- Annulez avec une mauvaise adresse, puis avec la bonne.

Hors de Docker, avec la base seule :

```bash
docker compose up -d --wait database
symfony console doctrine:migrations:migrate
symfony serve
```

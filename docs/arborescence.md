# Arborescence du projet

Chaque dossier et fichier du projet, avec son rôle et son origine. La colonne « Origine » indique qui l'a créé : **écrit** veut dire écrit pour ce projet, **recette** veut dire créé par une [recette Flex](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/02-composer-et-flex.md), **généré** veut dire créé par un outil.

```text
Debutant-Nv4/
├── .github/workflows/    Intégration continue
├── bin/                  Exécutables du projet
├── config/               Configuration de Symfony
├── docs/                 Documentation de formation
├── public/               Seul dossier exposé au web
├── src/                  Code PHP de l'application
├── templates/            Templates Twig
├── tests/                Tests automatisés
├── var/                  Cache, journaux et base de test (non versionné)
└── vendor/               Dépendances (non versionné)
```

## Racine

| Fichier | Rôle | Origine |
|---|---|---|
| [README.md](../README.md) | Présentation du niveau et démarrage | Écrit |
| [AGENTS.md](../AGENTS.md) | Consignes pour les assistants de code | Recette |
| [LICENSE](../LICENSE) | Licence MIT | Écrit |
| [composer.json](../composer.json) | Les dépendances demandées | Généré, puis complété |
| [composer.lock](../composer.lock) | Les versions exactes installées | Généré par Composer |
| [symfony.lock](../symfony.lock) | Les recettes appliquées | Généré par Flex |
| [Dockerfile](../Dockerfile) | La recette de l'image Docker, voir [docker.md](docker.md) | Écrit |
| [compose.yaml](../compose.yaml) | Le lancement des services `app` et `database` | Recette pour `database`, écrit pour `app` |
| [compose.override.yaml](../compose.override.yaml) | Le port de la base, publié sur votre machine seulement | Recette, puis modifié |
| [.dockerignore](../.dockerignore) | Ce qui n'entre pas dans l'image | Écrit |
| [.env](../.env) | Les variables par défaut, dont `DATABASE_URL`, `LOCK_DSN` et `APP_EVENT_CAPACITY` | Recette, puis complété |
| [.env.dev](../.env.dev) | Les variables de `dev` | Recette |
| [.env.test](../.env.test) | Les variables de `test` | Recette |
| [.gitignore](../.gitignore) | Ce que Git ne suit pas | Recette, puis complété |
| [.editorconfig](../.editorconfig) | Le format des fichiers pour les éditeurs | Recette |
| [.symfony.local.yaml](../.symfony.local.yaml) | Les réglages du serveur local du Symfony CLI | Recette |
| [phpunit.dist.xml](../phpunit.dist.xml) | La configuration de PHPUnit, dont la base SQLite et les 50 places des tests | Recette, puis complété |

Les fichiers `.env.local`, `.env.local.php` et `.env.*.local` sont personnels : ils sont ignorés par Git et absents de l'image, mais visibles du conteneur lancé (voir [docker.md](docker.md)). Le projet n'en a pas besoin. Un fichier `phpunit.xml` à la racine, lui aussi ignoré, remplacerait `phpunit.dist.xml` sur votre machine. `.DS_Store` est un fichier technique de macOS, ignoré.

## `.github/workflows/`

| Fichier | Rôle |
|---|---|
| [ci.yml](../.github/workflows/ci.yml) | La CI GitHub Actions, voir [ci-cd.md](ci-cd.md) |

## `bin/`

| Fichier | Rôle | Origine |
|---|---|---|
| [console](../bin/console) | Point d'entrée des commandes Symfony | Recette |
| [phpunit](../bin/phpunit) | Lanceur des tests | Recette |

## `config/`

Pour les fichiers communs à tous les projets, voir [la fiche du premier niveau](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/06-configuration-et-environnements.md).

| Fichier | Rôle | Origine |
|---|---|---|
| [bundles.php](../config/bundles.php) | Les bundles actifs par environnement, dont Doctrine et les migrations | Flex |
| [routes.yaml](../config/routes.yaml) | Le chargement des routes par attributs | Recette |
| [routes/framework.yaml](../config/routes/framework.yaml) | La route d'aperçu des erreurs, en `dev` | Recette |
| [services.yaml](../config/services.yaml) | Le nom et les dates de l'événement, et la déclaration des classes de `src/` comme services | Recette, puis complété |
| [preload.php](../config/preload.php) | Une optimisation de `prod`, inutilisée ici | Recette |
| [reference.php](../config/reference.php) | La description des options, à ne pas modifier | Généré |
| [schema.json](../config/schema.json) | La même description pour les éditeurs : elle active l'autocomplétion des fichiers YAML | Généré |
| [packages/cache.yaml](../config/packages/cache.yaml) | Le cache applicatif, sans réglage actif | Recette |
| [packages/csrf_protection.yaml](../config/packages/csrf_protection.yaml) | Les jetons CSRF sans état de la connexion, inutilisés ici | Recette |
| [packages/doctrine.yaml](../config/packages/doctrine.yaml) | La connexion, le mapping des entités et le suffixe `_test` | Recette |
| [packages/doctrine_migrations.yaml](../config/packages/doctrine_migrations.yaml) | Le dossier des migrations | Recette |
| [packages/form.yaml](../config/packages/form.yaml) | La protection CSRF sans état des classes de formulaire | Recette |
| [packages/framework.yaml](../config/packages/framework.yaml) | Le secret, la session et le mode test | Recette |
| [packages/lock.yaml](../config/packages/lock.yaml) | Le rangement des verrous, donné par `LOCK_DSN` | Recette |
| [packages/routing.yaml](../config/packages/routing.yaml) | Les réglages du routeur | Recette |
| [packages/twig.yaml](../config/packages/twig.yaml) | Les réglages de Twig, dont le thème de formulaire | Recette, puis complété |
| [packages/validator.yaml](../config/packages/validator.yaml) | Les réglages du Validator | Recette |

## `docs/`

| Fichier | Rôle |
|---|---|
| [arborescence.md](arborescence.md) | Ce document |
| [versions.md](versions.md) | Les versions de PHP, Symfony, FrankenPHP, PostgreSQL et des paquets |
| [base-de-donnees.md](base-de-donnees.md) | La table `registration` et les commandes pour inspecter la base |
| [docker.md](docker.md) | Docker expliqué ligne par ligne |
| [ci-cd.md](ci-cd.md) | La CI expliquée étape par étape |
| [formations/index.md](formations/index.md) | L'ordre de lecture et le parcours du code |
| [formations/01-cycle-de-vie-dun-formulaire.md](formations/01-cycle-de-vie-dun-formulaire.md) | De l'envoi à la réponse |
| [formations/02-types-de-champs.md](formations/02-types-de-champs.md) | Les types, les options, le thème et l'accessibilité |
| [formations/03-objet-de-saisie-et-entite.md](formations/03-objet-de-saisie-et-entite.md) | `RegistrationData` et `Registration` |
| [formations/04-validation.md](formations/04-validation.md) | Les contraintes, leur ordre, et une contrainte sur mesure |
| [formations/05-transformateurs-et-types-sur-mesure.md](formations/05-transformateurs-et-types-sur-mesure.md) | La conversion des valeurs |
| [formations/06-formulaire-par-attributs.md](formations/06-formulaire-par-attributs.md) | `#[AsFormType]` et les deux jetons CSRF |
| [formations/07-concurrence-et-donnees-personnelles.md](formations/07-concurrence-et-donnees-personnelles.md) | Le verrou, la référence et les messages |

## `public/`

| Fichier | Rôle | Origine |
|---|---|---|
| [index.php](../public/index.php) | Le contrôleur frontal, voir [la fiche HTTP](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/01-http-et-requete.md) | Recette |
| [css/app.css](../public/css/app.css) | La feuille de style du site | Écrit |
| [js/single-submit.js](../public/js/single-submit.js) | Bloque le second envoi d'un formulaire, voir [la fiche 7](formations/07-concurrence-et-donnees-personnelles.md#le-double-clic-sur-le-bouton-dinscription) | Écrit |

## `src/`

| Fichier | Rôle | Origine |
|---|---|---|
| [Kernel.php](../src/Kernel.php) | Le cœur de l'application | Recette |
| [Controller/HomeController.php](../src/Controller/HomeController.php) | La page d'accueil et les places restantes | `make:controller`, puis réécrit |
| [Controller/RegistrationController.php](../src/Controller/RegistrationController.php) | L'inscription et sa confirmation | `make:controller`, puis réécrit |
| [Controller/CancellationController.php](../src/Controller/CancellationController.php) | L'annulation | `make:controller`, puis réécrit |
| [Entity/Registration.php](../src/Entity/Registration.php) | L'entité, son mapping et `fromData()` | `make:entity`, puis réécrit |
| [Event/EventInfo.php](../src/Event/EventInfo.php) | L'événement : nom, capacité, dates et clôture | Écrit |
| [Form/RegistrationType.php](../src/Form/RegistrationType.php) | Le formulaire d'inscription | `make:form`, puis complété |
| [Form/PhoneType.php](../src/Form/PhoneType.php) | Le champ téléphone | Écrit |
| [Form/PhoneTransformer.php](../src/Form/PhoneTransformer.php) | La conversion d'un numéro français | Écrit |
| [Form/StrictIntegerTransformer.php](../src/Form/StrictIntegerTransformer.php) | Le refus d'un nombre à virgule | Écrit |
| [Form/PlainTextTransformer.php](../src/Form/PlainTextTransformer.php) | Le refus des caractères de contrôle et de l'UTF-8 invalide | Écrit |
| [Form/Extension/PlainTextExtension.php](../src/Form/Extension/PlainTextExtension.php) | L'ajout de ce refus à tous les champs texte | Écrit |
| [Migrations/Version20261215203112.php](../src/Migrations/Version20261215203112.php) | La création de la table `registration` | `make:migration` |
| [Registration/RegistrationData.php](../src/Registration/RegistrationData.php) | L'objet de saisie de l'inscription et ses contraintes | Écrit |
| [Registration/CancellationData.php](../src/Registration/CancellationData.php) | L'objet de saisie de l'annulation, qui est aussi son formulaire | Écrit |
| [Registration/TicketType.php](../src/Registration/TicketType.php) | L'enum des tarifs | Écrit |
| [Repository/RegistrationRepository.php](../src/Repository/RegistrationRepository.php) | Le dépôt, avec `countTakenSeats()` | `make:entity`, puis complété |
| [Validator/SeatsAvailable.php](../src/Validator/SeatsAvailable.php) | La contrainte des places restantes | `make:validator`, puis réécrit |
| [Validator/SeatsAvailableValidator.php](../src/Validator/SeatsAvailableValidator.php) | Son calcul | `make:validator`, puis réécrit |
| [Controller/.gitignore](../src/Controller/.gitignore), [Entity/.gitignore](../src/Entity/.gitignore), [Migrations/.gitignore](../src/Migrations/.gitignore), [Repository/.gitignore](../src/Repository/.gitignore) | Des fichiers vides, qui font exister les dossiers dans Git | Recette |

## `templates/`

| Fichier | Rôle | Origine |
|---|---|---|
| [base.html.twig](../templates/base.html.twig) | Le squelette de la page et les messages flash | Recette, puis réécrit |
| [home/index.html.twig](../templates/home/index.html.twig) | La page d'accueil | Écrit |
| [registration/new.html.twig](../templates/registration/new.html.twig) | Le formulaire d'inscription | Écrit |
| [registration/show.html.twig](../templates/registration/show.html.twig) | La confirmation | Écrit |
| [registration/closed.html.twig](../templates/registration/closed.html.twig) | La page après la clôture | Écrit |
| [cancellation/new.html.twig](../templates/cancellation/new.html.twig) | Le formulaire d'annulation | Écrit |
| [form/theme.html.twig](../templates/form/theme.html.twig) | Le thème des deux formulaires | Écrit |

## `tests/`

| Fichier | Rôle | Origine |
|---|---|---|
| [bootstrap.php](../tests/bootstrap.php) | Le démarrage des tests et la lecture des `.env` | Recette |
| [TrustedHostsTest.php](../tests/TrustedHostsTest.php) | Un hôte inconnu est refusé, les deux noms locaux sont acceptés | Écrit |
| [ResetDatabaseTrait.php](../tests/ResetDatabaseTrait.php) | La remise à zéro du schéma avant chaque test | Repris de Debutant-Nv3 |
| [concurrence.sh](../tests/concurrence.sh) | Les inscriptions simultanées, contre un vrai serveur. PHPUnit ne le lance pas | Écrit |
| [Config/DatabaseConfigTest.php](../tests/Config/DatabaseConfigTest.php) | Le garde-fou : SQLite en test, `serverVersion` égal à l'image | Repris de Debutant-Nv3 |
| [Controller/RegistrationControllerTest.php](../tests/Controller/RegistrationControllerTest.php) | L'accueil, l'inscription et la confirmation | `make:test`, puis complété |
| [Controller/CancellationControllerTest.php](../tests/Controller/CancellationControllerTest.php) | L'annulation | `make:test`, puis complété |
| [Event/EventInfoTest.php](../tests/Event/EventInfoTest.php) | Les valeurs de l'événement et l'instant de la clôture | `make:test`, puis complété |
| [Form/PhoneTransformerTest.php](../tests/Form/PhoneTransformerTest.php) | La conversion du téléphone, sans Symfony | `make:test`, puis complété |
| [Form/ThemeTest.php](../tests/Form/ThemeTest.php) | Les attributs d'accessibilité du thème | `make:test`, puis complété |
| [Registration/RegistrationDataTest.php](../tests/Registration/RegistrationDataTest.php) | Les contraintes de l'inscription | `make:test`, puis complété |
| [Repository/RegistrationRepositoryTest.php](../tests/Repository/RegistrationRepositoryTest.php) | Le comptage des places et les règles de l'entité | `make:test`, puis complété |
| [Docs/DocsConsistencyTest.php](../tests/Docs/DocsConsistencyTest.php) | Les tests de cohérence de la documentation | Repris de Debutant-Nv3, puis adapté |

## Dossiers générés

Ces dossiers n'existent pas sur GitHub : ils sont recréés sur chaque machine et ignorés par Git.

| Dossier ou fichier | Contenu | Recréé par |
|---|---|---|
| `vendor/` | Le code des dépendances | `composer install` |
| `var/cache/` | La configuration compilée, dont le conteneur, par environnement | Symfony, à la première requête |
| `var/log/` | Les journaux, s'il y en a | Symfony |
| `var/test.db` | La base SQLite des tests | Le premier test qui touche la base |
| `.phpunit.cache/` | Le cache de PHPUnit | PHPUnit |
| `public/bundles/` | Les fichiers publics des bundles, s'il y en a | `assets:install` |

Les données de PostgreSQL ne sont pas dans le projet : elles vivent dans le volume Docker `database_data`, voir [docker.md](docker.md).

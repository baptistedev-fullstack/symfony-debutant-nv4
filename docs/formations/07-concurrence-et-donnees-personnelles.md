# 7. Concurrence et données personnelles

## Ce que c'est

Cette fiche réunit deux sujets que les formulaires d'exemple oublient souvent.

La **concurrence** : plusieurs requêtes s'exécutent en même temps. Un code correct pour une personne seule peut être faux pour deux. On parle de **situation de compétition** (_race condition_) quand le résultat dépend de l'ordre d'arrivée, à quelques millisecondes près.

Les **données personnelles** : un nom, une adresse email, un numéro de téléphone. Le site doit les enregistrer, et éviter de les montrer à qui n'a pas à les voir, y compris par un message d'erreur trop bavard.

## Pourquoi ça existe

Il reste une place. Léa et Tom envoient le formulaire au même instant. Sans précaution :

| Temps | Requête de Léa | Requête de Tom |
|---|---|---|
| 1 | Compte les places : 1 restante | |
| 2 | | Compte les places : 1 restante |
| 3 | Enregistre | |
| 4 | | Enregistre |

Chaque requête a bien vérifié, et la soirée a une personne de trop. Le défaut se trouve **entre** la vérification et l'enregistrement. Aucun test ordinaire ne le montre, parce qu'un test envoie ses requêtes une par une.

## Où le voir dans ce projet

- [src/Controller/RegistrationController.php](../../src/Controller/RegistrationController.php) : `#[Lock]`, sur `new()`.
- [config/packages/lock.yaml](../../config/packages/lock.yaml) et [.env](../../.env) : `LOCK_DSN=flock`.
- [tests/concurrence.sh](../../tests/concurrence.sh) : les envois simultanés.
- [.github/workflows/ci.yml](../../.github/workflows/ci.yml) : le job qui lance ce script.
- [src/Entity/Registration.php](../../src/Entity/Registration.php) et [src/Migrations/Version20261215203112.php](../../src/Migrations/Version20261215203112.php) : les index uniques et la référence.
- [src/Controller/CancellationController.php](../../src/Controller/CancellationController.php) : le message unique.
- [templates/registration/show.html.twig](../../templates/registration/show.html.twig) : ce que la confirmation montre, et ne montre pas.

## Comment lire ce code

### `#[Lock]` : une requête à la fois

```php
#[Route('/inscription', name: 'app_registration_new', methods: ['GET', 'POST'])]
#[Lock('event-registration', methods: 'POST', blocking: true)]
public function new(/* ... */): Response
```

Un **verrou** (_lock_) est une autorisation qu'une seule requête peut tenir à la fois. Symfony le prend avant d'exécuter l'action, et le rend juste après, que l'action ait réussi ou levé une exception.

| Argument | Sens |
|---|---|
| `'event-registration'` | Le nom du verrou. Toutes les requêtes qui utilisent ce nom s'attendent |
| `methods: 'POST'` | Seuls les envois prennent le verrou. Afficher le formulaire reste libre |
| `blocking: true` | Attendre son tour. Sans cet argument, la seconde requête recevrait aussitôt une erreur 409 |

Avec le verrou, la requête de Tom attend à la porte. Quand elle entre, l'inscription de Léa est déjà enregistrée : le comptage donne 0 place, et Tom lit `L'événement est complet.`

Le verrou couvre toute l'action, donc **le comptage et l'enregistrement ensemble**. C'est la condition : un verrou posé seulement autour de `flush()` ne servirait à rien, puisque le comptage aurait déjà eu lieu.

Le prix : les envois passent un par un, même pour des personnes qui ne se gênent pas. Pour une soirée de 50 places, c'est invisible.

### Prouver que le verrou sert

Un test qui passe avec le verrou ne prouve rien si le même test passe aussi sans lui. [tests/concurrence.sh](../../tests/concurrence.sh) a donc été essayé **dans les deux cas**, sur PostgreSQL, avec 3 places et 10 envois simultanés.

Au premier essai, `#[Lock]` a été retiré, et le script lancé six fois :

| Lancement sans verrou | 1 | 2 | 3 | 4 | 5 | 6 |
|---|---|---|---|---|---|---|
| Inscrits, pour 3 places | **3** | 4 | 6 | 9 | 4 | 4 |

Le défaut est réel : jusqu'à 9 inscrits pour 3 places. Mais regardez le premier lancement : 3 inscrits, le bon résultat, **par chance**. La fenêtre dangereuse ne dure que quelques millisecondes, et les requêtes peuvent très bien passer l'une après l'autre. Dans la CI, ce lancement aurait été vert alors que le verrou manquait.

Le script a donc été amélioré en deux temps :

1. **Un départ vraiment simultané.** Une seule commande `curl --parallel --parallel-immediate` envoie toutes les requêtes, au lieu de dix commandes lancées en arrière-plan, qui démarraient avec un léger décalage. Sans verrou, une manche échoue alors 12 fois sur 15. Envoyer plus de requêtes n'aide pas : avec 40 envois, 7 fois sur 15 seulement.
2. **Dix manches au lieu d'une.** La table est vidée avant chaque manche, et une seule manche fausse suffit à faire échouer le script.

| Version finale du script | Résultat |
|---|---|
| Sans `#[Lock]` | 65 lancements, 65 échecs |
| Avec `#[Lock]` | 10 lancements, 10 réussites, en 2,3 secondes environ chacun |

La leçon dépasse ce projet : **un test de concurrence se juge d'abord sur sa capacité à échouer**. S'il n'échoue que de temps en temps quand la protection manque, il faut le répéter jusqu'à ce que le hasard ne compte plus.

### Lire le script

Une manche envoie 10 inscriptions, avec 10 adresses différentes, et compte les statuts :

| Statut reçu | Sens pour le script |
|---|---|
| 303 | Inscrit |
| 422 | Refusé |
| Tout autre, dont 500, 403 ou une connexion perdue | Échec immédiat |

La manche est réussie si le nombre de 303 est exactement la capacité. Trop d'inscrits révèle le défaut du verrou ; trop peu révélerait un autre problème.

Le script envoie `registration[_token]=csrf-token` et l'en-tête `Origin` du site. C'est permis par le jeton sans état du formulaire d'inscription, expliqué dans [la fiche 6](06-formulaire-par-attributs.md#deux-formulaires-deux-jetons-csrf) : il protège contre une page piégée ouverte dans un navigateur, pas contre un script, qui choisit librement ses en-têtes.

Pour le lancer sur votre machine, une fois le site démarré et la migration appliquée :

```bash
APP_EVENT_CAPACITY=3 docker compose up -d --wait app
bash tests/concurrence.sh http://localhost:8080 3 \
  "docker compose exec -T database psql -U app -d app -c 'TRUNCATE registration'"
docker compose up -d --wait app
```

**Attention** : `TRUNCATE` vide la table. Vos inscriptions d'essai sont perdues. La dernière commande relance le site avec ses 50 places. Voici le début et la fin de ce qui s'affiche :

```text
Manche 1/10 : 10 envois, 3 inscrits (303), 7 refusés (422), 0 inattendus.
...
Manche 10/10 : 10 envois, 3 inscrits (303), 7 refusés (422), 0 inattendus.
OK : exactement 3 inscrits à chaque manche.
```

Pourquoi un script, et pas un test PHPUnit ? Les tests fonctionnels n'ouvrent pas de vraies connexions : ils exécutent les requêtes une par une, dans un seul processus PHP. Il faut un vrai serveur pour avoir de vraies requêtes simultanées.

### La limite de `flock`

`LOCK_DSN=flock` range le verrou dans un **fichier**. Dans le conteneur `app`, il s'agit de `/tmp/sf.event-registration.BwZcy+W.lock`. Le système d'exploitation garantit qu'un seul programme tient ce fichier à la fois.

C'est simple, sans rien à installer. Mais **ce verrou ne vaut que pour les programmes qui voient le même fichier**. Avec deux serveurs, chacun a son `/tmp`, donc son verrou, et les deux requêtes passent. Deux conteneurs `app` sur une même machine seraient dans le même cas, puisque chaque conteneur a son propre `/tmp`.

La solution serait un verrou rangé dans un endroit commun, par exemple la base. Le commentaire de [.env](../../.env) en donne la forme : `postgresql+advisory://...`. Le code ne changerait pas, seule la variable `LOCK_DSN` serait différente. Ce projet n'a qu'un conteneur : `flock` suffit.

### L'index unique, dernier rempart

La règle « une seule inscription par adresse » a trois protections, de la plus aimable à la plus ferme :

| Protection | Où | Si elle est seule |
|---|---|---|
| `UniqueEntity` | [RegistrationData](../../src/Registration/RegistrationData.php) | Message clair, mais deux requêtes simultanées passent |
| `#[Lock]` | [RegistrationController](../../src/Controller/RegistrationController.php) | Empêche les requêtes simultanées, sur un seul serveur |
| `UNIQUE INDEX` sur `email` | La base, par la [migration](../../src/Migrations/Version20261215203112.php) | Refuse toujours le doublon, par une erreur |

Seule la base voit **toutes** les écritures, d'où qu'elles viennent. Si les deux premières protections étaient contournées, par exemple avec deux serveurs, Doctrine lèverait une `UniqueConstraintViolationException`. La personne verrait une erreur 500, ce qui est désagréable, mais la table resterait juste. Le contrôleur n'a volontairement pas de `try/catch` : cette erreur ne doit pas arriver, et si elle arrive, il faut la voir. `testEmailIsUniqueInTheDatabase()` vérifie que la base refuse le doublon.

Le nombre de places, lui, n'a **pas** de protection équivalente dans la base : aucune contrainte de table n'additionne les lignes. Il dépend entièrement du verrou. C'est pourquoi c'est lui que teste `concurrence.sh`.

### Le double clic sur le bouton d'inscription

Le verrou ordonne les envois, il ne les reconnaît pas. Un double clic envoie deux requêtes identiques :

1. La première prend le verrou, inscrit la personne et répond `303` vers la page de confirmation.
2. La seconde attend le verrou, puis lit que l'adresse est déjà inscrite et répond `422` avec `Cette adresse est déjà inscrite.`

Le navigateur affiche en général la **dernière** réponse reçue. La personne est inscrite, mais elle lit une erreur et ne voit jamais sa référence : elle ne pourra donc pas annuler. L'annulation a le même défaut atténué : un `303`, puis un `422` avec `Aucune inscription ne correspond à ces informations.`

Une session ne règle rien ici : le second envoi part avant que le navigateur ait reçu la réponse au premier, donc avant que la session sache quoi que ce soit. C'est dans le navigateur qu'il faut agir, avec [public/js/single-submit.js](../../public/js/single-submit.js) :

```js
document.addEventListener('submit', (event) => {
    const form = event.target;

    if (form.dataset.submitted) {
        event.preventDefault();

        return;
    }

    form.dataset.submitted = 'true';
    // aria-disabled plutôt que disabled : le bouton garde le focus du clavier.
    event.submitter?.setAttribute('aria-disabled', 'true');
});
```

- L'événement `submit` se produit pour un clic comme pour la touche Entrée. L'écouter sur `document` couvre tous les formulaires du site, donc aussi l'annulation.
- Le premier envoi pose une marque sur le formulaire, `data-submitted`. Le suivant la trouve, et `preventDefault()` l'arrête avant qu'une requête parte.
- `aria-disabled` annonce le bouton comme indisponible aux lecteurs d'écran, et [app.css](../../public/css/app.css) le grise.

La fin du fichier retire la marque à l'événement `pageshow`. Avec le bouton « Précédent », le navigateur peut rendre la page telle qu'elle était, marque comprise : le formulaire resterait bloqué.

[base.html.twig](../../templates/base.html.twig) charge le script sur toutes les pages. `defer` le fait exécuter une fois la page lue, sans retarder son affichage.

**Le script rend service, il ne protège pas les données.** Un visiteur sans JavaScript peut encore envoyer deux fois. Ses données restent justes, grâce au verrou et à l'index unique, mais il peut lire l'erreur. Pour couvrir ce cas, il faudrait un **identifiant d'envoi unique**, placé dans le formulaire et enregistré avec l'inscription sous un index unique : le serveur reconnaîtrait la répétition et renverrait la même redirection. Cela demande une colonne et une migration de plus. Le cas figure dans les [limites connues](../../README.md#limites-connues).

### Une référence impossible à deviner

La page de confirmation a pour adresse `/inscription/{reference}`, par exemple `/inscription/f0b90f29-0bb1-4b8b-9d86-31865890630a`. Pourquoi pas `/inscription/12` ?

Avec un numéro, il suffirait d'essayer 11, 13, 14 pour lire le nom de tous les inscrits. Un **UUID** de version 4 contient 122 bits tirés au hasard : en essayer ne mène à rien. L'`id` existe toujours dans la base, mais il ne sort jamais de l'application.

La route n'accepte que cette forme, avec `Requirement::UUID_V4`. `/inscription/1` et `/inscription/abc` donnent une 404, tout comme une référence bien formée mais inconnue.

Cette adresse fonctionne donc comme une clé : **qui a le lien voit la page**. Elle peut rester dans un historique ou être transférée. La page ne montre pour cette raison que le nom, le tarif, le nombre de places et la référence. Ni l'email, ni le téléphone, ni le commentaire, ni la carte étudiante. `testValidRegistrationIsSaved()` vérifie que l'email et le téléphone n'y figurent pas, et `testConfirmationPageShowsReservedSeatsAndNoPrivateData()` que le commentaire et le numéro de carte étudiante n'y figurent pas non plus. Et la référence seule ne permet pas d'annuler : il faut aussi l'adresse email.

### Des messages qui ne révèlent rien

Sur `/annulation`, trois erreurs sont possibles, et elles donnent toutes la même réponse :

| Saisie | Réponse |
|---|---|
| Bonne référence, mauvais email | `Aucune inscription ne correspond à ces informations.` |
| Bon email, mauvaise référence | `Aucune inscription ne correspond à ces informations.` |
| Les deux inconnus | `Aucune inscription ne correspond à ces informations.` |

Des messages plus précis seraient tentants, comme « Cette adresse n'est pas inscrite ». Ils permettraient à n'importe qui de tester une liste d'adresses et d'apprendre qui vient à la soirée. `testMismatchKeepsTheRegistration()` couvre les trois cas.

Une référence mal écrite, comme `abc`, reçoit un message différent : `Cette référence n'est pas valide.` Il ne révèle rien, puisqu'il ne dépend que de la forme du texte, pas du contenu de la base.

### Et un message qui révèle encore

Sur `/inscription`, une adresse déjà utilisée reçoit `Cette adresse est déjà inscrite.` Ce message révèle exactement ce que l'annulation cache : en essayant d'inscrire l'adresse d'une personne, on apprend si elle participe.

C'est un **compromis**, pas un oubli. Sans ce message, une personne honnête qui s'inscrit deux fois ne comprendrait pas le refus. Pour faire mieux, il faudrait répondre la même chose dans les deux cas, « vérifiez vos emails », puis envoyer par email soit une confirmation, soit un rappel de l'inscription existante. Seul le propriétaire de l'adresse connaîtrait alors la réponse. Ce projet n'envoie pas d'emails : ils arrivent en Junior-Nv3.

L'important est de savoir ce que chaque message apprend à un inconnu, et de le décider.

## Commandes officielles utilisées

```bash
composer require symfony/lock symfony/uid
```

Installe les verrous et les UUID. La recette de `symfony/lock` crée [config/packages/lock.yaml](../../config/packages/lock.yaml) et ajoute `LOCK_DSN=flock` à [.env](../../.env).

```bash
php bin/console debug:router app_registration_show
```

Montre l'exigence posée sur `reference`.

## À retenir

- Vérifier puis enregistrer, c'est deux étapes : une autre requête peut passer entre les deux.
- Un verrou doit couvrir la vérification **et** l'enregistrement.
- Un test de concurrence doit échouer à coup sûr quand la protection manque ; une seule manche ne suffisait pas.
- `flock` ne protège qu'un seul serveur.
- La base est le dernier rempart pour l'unicité, mais pas pour le nombre de places.
- Une adresse impossible à deviner est une clé : la page derrière doit en montrer le moins possible.
- Chaque message d'erreur apprend quelque chose à un inconnu. Demandez-vous quoi.
- Un verrou ordonne les envois, il ne détecte pas un envoi répété : c'est le script de la page qui arrête le double clic.

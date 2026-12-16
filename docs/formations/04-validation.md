# 4. La validation

## Ce que c'est

**Valider**, c'est vérifier qu'une donnée respecte des règles. En Symfony, une règle est une **contrainte**, écrite en attribut au-dessus d'une propriété ou d'une classe : `#[Assert\NotNull]`, `#[Assert\Range(min: 0, max: 3)]`. Le composant **Validator** lit ces attributs, les applique à un objet, et rend la liste des **violations** : quel champ, quel message.

Le niveau précédent a présenté [les contraintes simples](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/06-validation-et-csrf.md#les-quatre-contraintes) et le statut 422. Cette fiche va plus loin : des règles qui dépendent d'un autre champ, des règles évaluées dans un ordre choisi, et une contrainte écrite pour ce projet.

## Pourquoi ça existe

Rassembler les règles sur l'objet de saisie évite de les disperser dans le contrôleur. On les lit d'un coup d'œil, on les teste sans navigateur, et elles s'appliquent d'où que viennent les données.

Dès qu'un formulaire grandit, trois questions se posent, et ce projet répond aux trois :

| Question | Réponse |
|---|---|
| Comment n'exiger la carte étudiante qu'au tarif étudiant ? | `Assert\When` |
| Comment n'afficher qu'un message par champ, et ne pas interroger la base pour une saisie fausse ? | `Assert\Sequentially` et `Assert\GroupSequence` |
| Comment vérifier qu'il reste des places ? | Une contrainte sur mesure, `SeatsAvailable` |

## Où le voir dans ce projet

- [src/Registration/RegistrationData.php](../../src/Registration/RegistrationData.php) : toutes les règles de l'inscription.
- [src/Validator/SeatsAvailable.php](../../src/Validator/SeatsAvailable.php) et [src/Validator/SeatsAvailableValidator.php](../../src/Validator/SeatsAvailableValidator.php) : la contrainte sur mesure.
- [src/Registration/CancellationData.php](../../src/Registration/CancellationData.php) : les règles de l'annulation.
- [tests/Registration/RegistrationDataTest.php](../../tests/Registration/RegistrationDataTest.php) : chaque règle testée sans navigateur.
- [tests/Controller/RegistrationControllerTest.php](../../tests/Controller/RegistrationControllerTest.php) : les mêmes règles, vues par le formulaire.

## Comment lire ce code

### Un champ, un message : `Sequentially`

Par défaut, toutes les contraintes d'une propriété sont évaluées, et chacune peut ajouter son message. Un nom vide enfreindrait `NotBlank` **et** `Length(min: 2)` : deux messages pour une seule erreur.

```php
#[Assert\Sequentially([
    new Assert\NotBlank(message: 'Indiquez votre nom.'),
    new Assert\Length(min: 2, max: 100, minMessage: 'Le nom doit contenir entre 2 et 100 caractères.', maxMessage: 'Le nom doit contenir entre 2 et 100 caractères.'),
])]
public ?string $fullName = null {
```

`Sequentially` évalue ses contraintes dans l'ordre et **s'arrête à la première qui échoue**. Un nom vide ne donne que `Indiquez votre nom.` Les contraintes s'écrivent ici avec `new`, parce qu'elles sont des valeurs passées à une autre contrainte, et non des attributs.

L'email suit le même principe. Une adresse de 190 lettres sans `@` est à la fois mal formée et trop longue : elle ne reçoit qu'un message, ce que vérifie `testTooLongEmailWithoutAtSignIsReportedOnce()`.

Le revers : `Sequentially` cache ces contraintes au devineur de types du formulaire. La [fiche 2](02-types-de-champs.md#quand-la-supposition-ne-suffit-pas) montre ce qu'il a fallu écrire à la main.

### Une règle conditionnelle : `When`

```php
#[Assert\When(
    expression: static function (self $data): bool {
        return TicketType::Student === $data->ticket;
    },
    constraints: [
        new Assert\NotBlank(message: 'Indiquez votre numéro de carte étudiante.'),
        new Assert\Regex(pattern: '/^[A-Z0-9]{8,12}$/', message: 'Le numéro contient 8 à 12 lettres majuscules ou chiffres.'),
    ],
)]
public ?string $studentCard = null;
```

`When` appelle la fonction avec l'objet entier, et n'applique ses contraintes que si elle répond `true`. Au tarif normal, `studentCard` peut contenir n'importe quoi : `testStudentCardIsOptionalForARegularTicket()` essaie avec `pas valide`. L'entité ne gardera pas cette valeur, voir [la fiche 3](03-objet-de-saisie-et-entite.md#une-règle-métier-dans-le-constructeur).

Pourquoi pas `Sequentially` ici aussi ? Parce que `Regex` ignore une valeur vide. Une carte absente ne donne donc qu'un message, celui de `NotBlank`.

### Pourquoi `static function`, et pas `static fn`

Depuis PHP 8.5, on peut écrire une fonction anonyme dans un attribut, mais pas sous n'importe quelle forme :

| Écriture dans un attribut | Réponse de PHP 8.5 |
|---|---|
| `static fn (self $data): bool => ...` | `Constant expression contains invalid operations` |
| `function (self $data): bool { ... }` | `Closures in constant expressions must be static` |
| `static function (self $data): bool { ... }` | Accepté |

Un attribut est lu en dehors de toute méthode : il n'y a là ni `$this`, ni variables autour. `static` dit que la fonction n'utilise pas `$this`. La forme courte `fn`, elle, capture automatiquement les variables qui l'entourent : PHP la refuse donc dans un attribut, même avec `static`. Dans [RegistrationType](../../src/Form/RegistrationType.php), `static fn` est permis, parce que ce code se trouve dans une méthode ordinaire.

`When` accepte aussi une condition écrite dans une chaîne. Il faut alors installer `symfony/expression-language`. La fonction PHP ne demande aucun paquet, et l'éditeur la comprend.

### Les groupes et leur ordre : `GroupSequence`

Chaque contrainte appartient à un **groupe**. Sans précision, c'est celui de la classe, `RegistrationData`. Deux contraintes de ce projet sont rangées dans un autre groupe, `Database`, parce qu'elles interrogent la base :

```php
#[Assert\GroupSequence(['RegistrationData', 'Database'])]
#[UniqueEntity(fields: ['email'], entityClass: Registration::class, message: 'Cette adresse est déjà inscrite.', groups: ['Database'])]
#[SeatsAvailable(groups: ['Database'])]
class RegistrationData
```

`GroupSequence` donne l'ordre : d'abord les règles de `RegistrationData`, puis celles de `Database`, **seulement si les premières n'ont trouvé aucune erreur**.

`Sequentially` et `GroupSequence` se ressemblent, à deux échelles différentes :

| | `Sequentially` | `GroupSequence` |
|---|---|---|
| Porte sur | Une propriété | L'objet entier |
| S'arrête | À la première contrainte en échec | Au premier groupe en échec |
| Sert ici à | N'afficher qu'un message par champ | Ne pas interroger la base si une règle simple échoue |

`testDatabaseIsNotQueriedWhenTheInputIsInvalid()` envoie une adresse déjà inscrite avec un nom vide, et n'attend qu'une erreur : celle du nom.

**La limite à connaître.** La séquence ne tient compte que des contraintes de l'objet. Une erreur de **conversion** appartient au formulaire, pas à `RegistrationData`. Si l'on envoie `companions=abc` avec une adresse déjà inscrite, la valeur `abc` n'est jamais écrite dans l'objet, qui garde son `0` de départ. L'objet est donc correct, le groupe `Database` est évalué, et la page affiche les deux erreurs : celle de l'adresse et celle du nombre. Un jeton CSRF refusé a le même effet, pour la même raison. Rien de faux n'est enregistré, mais la base a été interrogée.

### `UniqueEntity` sur une classe qui n'est pas une entité

`UniqueEntity` vérifie qu'aucune ligne ne porte déjà cette valeur. Elle est faite pour les entités, et `RegistrationData` n'en est pas une. L'option `entityClass` dit dans quelle table chercher.

Cette contrainte sert à afficher un message clair. Elle ne **garantit** rien à elle seule : entre sa lecture et l'enregistrement, une autre requête peut passer. La garantie vient du verrou et de l'index unique, voir [la fiche 7](07-concurrence-et-donnees-personnelles.md).

### Une contrainte sur mesure : `SeatsAvailable`

Aucune contrainte de Symfony ne sait compter les places d'une soirée. Une contrainte se compose de deux classes :

| Classe | Rôle |
|---|---|
| [SeatsAvailable](../../src/Validator/SeatsAvailable.php) | L'attribut : ses messages, et l'endroit où on peut le poser |
| [SeatsAvailableValidator](../../src/Validator/SeatsAvailableValidator.php) | Le travail. Symfony le trouve par son nom : celui de la contrainte, suivi de `Validator` |

`SeatsAvailable` se pose sur la **classe**, pas sur une propriété. C'est ce que disent `#[\Attribute(\Attribute::TARGET_CLASS)]`, pour PHP, et `getTargets()`, pour Symfony. Le validateur reçoit ainsi tout l'objet.

Le validateur est un service : il reçoit ses dépendances par son constructeur, ici `EventInfo` pour la capacité et `RegistrationRepository` pour les places prises. Le cœur du calcul :

```php
$remaining = $this->event->capacity - $this->registrations->countTakenSeats();

if ($remaining <= 0) {
    $this->context->buildViolation($constraint->fullMessage)
        ->atPath('companions')
        ->addViolation();
} elseif (1 + $value->companions > $remaining) {
```

- `countTakenSeats()` additionne `1 + companions` pour chaque inscription, dans [RegistrationRepository](../../src/Repository/RegistrationRepository.php) : une personne avec deux accompagnants occupe trois places.
- `buildViolation()` prépare l'erreur, et `atPath('companions')` la place sur ce champ. Sans `atPath()`, l'erreur d'une contrainte de classe irait en haut du formulaire.
- `setParameter('{{ remaining }}', ...)` remplit l'emplacement du message. Ce n'est pas du Twig, même si l'écriture est la même.

Juste avant, le validateur s'arrête si `companions` vaut `null`. Une contrainte ne signale que ce qui la concerne : l'absence de valeur est le travail de `NotNull`.

### Le navigateur aide, le serveur décide

| Règle | Dans le navigateur | Sur le serveur |
|---|---|---|
| Nom obligatoire | `required` | `NotBlank` |
| Nom de 100 caractères au plus | `maxlength="100"` | `Length` |
| Nom de 2 caractères au moins | Rien | `Length` |
| Email bien formé | `type="email"` | `Email` |
| De 0 à 3 accompagnants | `type="number"`, sans minimum ni maximum | `Range` |
| Commentaire de 500 caractères au plus | Rien | `Length` |
| Carte obligatoire au tarif étudiant | Rien | `When` |
| Adresse jamais inscrite, places restantes | Rien | `UniqueEntity`, `SeatsAvailable` |

La colonne du milieu donne une réponse immédiate, sans aller-retour. Elle se contourne en envoyant la requête sans la page. La colonne de droite est la seule qui protège, et elle est complète : retirer toute la colonne du milieu ne laisserait passer aucune donnée fausse.

## Commandes officielles utilisées

```bash
php bin/console make:validator SeatsAvailable
```

Génère les deux classes de la contrainte. Le code produit vise une propriété et un texte ; la cible, les messages et la vérification ont été réécrits.

```bash
php bin/console debug:validator 'App\Registration\RegistrationData'
```

Liste chaque contrainte avec son groupe. `UniqueEntity` et `SeatsAvailable` y figurent dans `Database`, les autres dans `Default, RegistrationData`.

## À retenir

- `Sequentially` : un message à la fois pour un champ.
- `When` : une règle qui dépend d'un autre champ. Dans un attribut, la fonction s'écrit `static function`.
- `GroupSequence` : les règles qui coûtent cher après les autres. Une erreur de conversion ou de jeton CSRF n'arrête pas cette séquence.
- Une contrainte sur mesure, c'est deux classes : l'attribut et son validateur, qui est un service.
- Les attributs HTML aident la personne ; seul le serveur protège les données.

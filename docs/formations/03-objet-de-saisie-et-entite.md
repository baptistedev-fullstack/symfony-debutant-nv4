# 3. L'objet de saisie et l'entité

## Ce que c'est

Ce projet a deux classes pour une inscription :

| Classe | Rôle | Peut-elle être vide ou fausse ? |
|---|---|---|
| `RegistrationData` | Recevoir la saisie telle qu'elle arrive | Oui, c'est son travail |
| `Registration` | Représenter une inscription enregistrée | Non, jamais |

`RegistrationData` est un **DTO**, pour _Data Transfer Object_ : un objet qui ne sert qu'à transporter des données d'un endroit à un autre. Ici, du formulaire vers l'entité. Il n'a pas de table, et disparaît à la fin de la requête.

`Registration` est une **entité** Doctrine, comme [celle du niveau précédent](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/01-orm-et-entites.md). Chaque objet correspond à une ligne de la table `registration`.

## Pourquoi ça existe

Au niveau précédent, le formulaire remplissait directement l'entité `Note`. C'est court, mais l'entité devait alors accepter d'être vide : une propriété `?string $title = null`, un `setTitle()`, et l'espoir que personne n'enregistre une note sans titre.

Un formulaire a **besoin** de cette tolérance. Il affiche une page vide, puis reçoit des valeurs fausses qu'il doit garder pour les réafficher. Une inscription, elle, n'a aucune raison d'exister sans nom.

Deux autres différences justifient ici deux classes :

- La saisie contient `acceptTerms`, qui n'est pas enregistré.
- L'entité contient `reference` et `createdAt`, que personne ne doit pouvoir saisir. Comme `RegistrationData` ne les a pas, aucun formulaire ne peut les modifier, même trafiqué.

Le prix : une classe de plus, et une copie des valeurs de l'une vers l'autre. Pour un CRUD simple, lier le formulaire à l'entité reste un bon choix.

## Où le voir dans ce projet

- [src/Registration/RegistrationData.php](../../src/Registration/RegistrationData.php) : l'objet de saisie.
- [src/Entity/Registration.php](../../src/Entity/Registration.php) : l'entité, avec son constructeur privé et `fromData()`.
- [src/Controller/RegistrationController.php](../../src/Controller/RegistrationController.php) : le passage de l'un à l'autre.
- [src/Registration/TicketType.php](../../src/Registration/TicketType.php) : l'enum, partagé par les deux.
- [tests/Registration/RegistrationDataTest.php](../../tests/Registration/RegistrationDataTest.php) et [tests/Repository/RegistrationRepositoryTest.php](../../tests/Repository/RegistrationRepositoryTest.php) : les règles de chacun.

## Comment lire ce code

### `RegistrationData` accepte le vide

```php
public ?string $phone = null;
public ?TicketType $ticket = TicketType::Regular;
public ?int $companions = 0;
public bool $acceptTerms = false;
```

Les propriétés sont publiques : le formulaire les lit et les écrit directement, sans accesseur. Presque toutes acceptent `null`. C'est nécessaire même pour `companions`, qui a une valeur de départ : si la personne efface le champ, le formulaire écrit `null`, et une propriété `int` le refuserait par une erreur. Avec `?int`, la valeur est rangée, puis la contrainte `NotNull` répond `Choisissez un nombre entre 0 et 3.`

La règle : **l'objet de saisie accepte le faux, la validation le signale**.

### Les _property hooks_ : nettoyer à l'écriture

Depuis PHP 8.4, une propriété peut contenir du code exécuté quand on l'écrit :

```php
public ?string $email = null {
    set(?string $value) => null === $value ? null : mb_strtolower(mb_trim($value));
}
```

À lire ainsi : à chaque écriture dans `$email`, PHP appelle ce code avec la valeur donnée, et range son **résultat** dans la propriété. `$data->email = ' Lea@Exemple.FR '` enregistre `lea@exemple.fr`.

Le formulaire écrit dans la propriété comme n'importe quel code : le _hook_ s'exécute donc sans que le formulaire le sache. Avant PHP 8.4, il aurait fallu une propriété privée, un `getEmail()` et un `setEmail()`.

Pourquoi nettoyer ici, alors que le formulaire retire déjà les espaces au bord de chaque champ ? Pour que la règle vaille **partout** : dans un test, une commande, ou une future API, qui rempliraient l'objet sans formulaire. `mb_trim()` retire aussi les espaces insécables, fréquents dans un texte copié depuis une page ou un document ; l'ancienne fonction `trim()` les laisse.

Les minuscules, en revanche, ne viennent que du _hook_, et elles ont une conséquence importante. `Lea@Exemple.FR` et `lea@exemple.fr` désignent en pratique la même boîte. Sans cette normalisation, la même personne pourrait s'inscrire deux fois : l'index unique de la base compare les textes exactement. `testSameEmailWrittenDifferentlyIsRejected()` le vérifie par le formulaire, et `testNonBreakingSpacesAreRemovedFromTheEdges()` directement sur l'objet.

### `Registration` ne peut pas être incomplète

Dans [src/Entity/Registration.php](../../src/Entity/Registration.php), les types disent ce qui est obligatoire :

```php
#[ORM\Column(length: 100)]
private string $fullName;

#[ORM\Column(length: 16, nullable: true)]
private ?string $phone;
```

`fullName` est un `string`, pas un `?string`. `phone` accepte `null`, parce qu'une inscription sans téléphone est correcte. Seul `id` fait exception : il vaut `null` jusqu'à l'enregistrement, quand la base attribue un numéro.

La classe ferme ensuite toutes les autres portes :

- **Pas de mutateur.** Aucune méthode `set...()` : une inscription enregistrée ne change pas.
- **Un constructeur privé.** `new Registration()` est interdit hors de la classe.
- **Une seule entrée**, la méthode statique `fromData()`.

```php
private function __construct(RegistrationData $data, \DateTimeImmutable $now)
{
    $this->reference = Uuid::v4();
    $this->fullName = $data->fullName;
    // ...
    $this->studentCard = TicketType::Student === $data->ticket ? $data->studentCard : null;
    // ...
    $this->createdAt = $now;
}

public static function fromData(RegistrationData $data, \DateTimeImmutable $now): self
{
    return new self($data, $now);
}
```

`fromData()` est un **constructeur nommé** : son nom dit d'où vient l'objet. Elle ne valide pas les données, elle suppose que c'est fait. Si quelqu'un l'appelle avec un objet vide, PHP s'arrête sur une `TypeError` : `Cannot assign null to property App\Entity\Registration::$fullName of type string`. L'erreur est brutale, mais rien de faux n'atteint la base.

Doctrine, lui, sait relire une inscription sans passer par le constructeur. Le constructeur privé ne le gêne pas.

### Une règle métier dans le constructeur

La ligne de `studentCard` mérite une seconde lecture. Le scénario : une personne choisit le tarif étudiant, tape son numéro de carte, change d'avis et revient au tarif normal. Le champ contient toujours le numéro, et le navigateur l'envoie.

L'inscription est correcte, et le numéro ne sert plus à rien. L'entité ne le garde donc pas. Ne pas enregistrer une donnée personnelle inutile est la meilleure façon de la protéger. `testStudentCardIsNotSavedForARegularTicket()` rejoue ce scénario.

### L'heure vient de l'extérieur

`fromData()` reçoit `$now` au lieu d'écrire `new \DateTimeImmutable()`. Le contrôleur obtient l'heure par `ClockInterface`, un service de Symfony. Dans les tests, `ClockSensitiveTrait::mockTime('2030-06-14')` arrête cette horloge à la date voulue, et l'application croit y être. C'est ainsi que les tests vérifient la clôture sans attendre 2030.

### L'entité générée, puis fermée

`make:entity` a produit une entité ordinaire : toutes les propriétés acceptent `null`, et chacune a son mutateur. La transformation s'est faite à la main : types sans `?`, mutateurs retirés, constructeur privé, `unique: true` sur `reference` et `email`. La commande donne le mapping, le projet décide des règles.

## Commandes officielles utilisées

```bash
php bin/console make:entity Registration \
  --field=reference:uuid --field=fullName:string:100 --field=email:string:180 \
  --field='phone:string:16?' --field='ticket:enum:App\Registration\TicketType' \
  --field='studentCard:string:12?' --field=companions:smallint \
  --field='comment:text?' --field=createdAt:datetime_immutable
```

Crée l'entité et son dépôt en une fois. Chaque `--field` s'écrit `nom:type:longueur`, et un `?` final rend la colonne facultative. Sans `--field`, la commande pose les questions une par une.

```bash
symfony console make:migration
symfony console doctrine:migrations:migrate
```

Génère la migration à partir de l'entité, puis l'applique. Voir [la fiche sur les migrations](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/03-migrations.md).

## À retenir

- L'objet de saisie accepte le vide et le faux ; l'entité, jamais.
- Un champ absent de l'objet de saisie ne peut pas être modifié par un formulaire trafiqué.
- Un _property hook_ nettoie une valeur à chaque écriture, d'où qu'elle vienne.
- Un constructeur privé et `fromData()` garantissent qu'une inscription naît complète.
- Une donnée personnelle inutile ne s'enregistre pas.

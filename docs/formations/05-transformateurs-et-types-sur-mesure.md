# 5. Transformateurs et types sur mesure

## Ce que c'est

Un **transformateur** (_data transformer_) convertit une valeur dans les deux sens : de PHP vers l'écran, et de la saisie vers PHP. Il a deux méthodes :

| Méthode | Sens | Exemple avec le téléphone |
|---|---|---|
| `transform()` | De l'objet vers la page | `+33612345678` devient `06 12 34 56 78` |
| `reverseTransform()` | De la saisie vers l'objet | `06.12.34.56.78` devient `+33612345678` |

Un **type sur mesure** est un type de champ écrit pour le projet. Une **extension de type** modifie un type existant, partout où il est utilisé.

## Pourquoi ça existe

Ce qui est pratique à lire n'est pas toujours pratique à stocker. Une personne écrit son numéro avec des espaces, des points, ou l'indicatif international. La base a besoin d'une seule forme, sinon `0612345678` et `06 12 34 56 78` seraient deux numéros différents.

Le transformateur est l'endroit prévu pour cette traduction. Le contrôleur et l'entité ne connaissent que la forme propre, et la personne ne voit que la forme lisible.

## Où le voir dans ce projet

- [src/Form/PhoneTransformer.php](../../src/Form/PhoneTransformer.php) : la conversion du numéro.
- [src/Form/PhoneType.php](../../src/Form/PhoneType.php) : le champ téléphone.
- [src/Form/StrictIntegerTransformer.php](../../src/Form/StrictIntegerTransformer.php) : le filtre du nombre d'accompagnants.
- [src/Form/PlainTextTransformer.php](../../src/Form/PlainTextTransformer.php) et [src/Form/Extension/PlainTextExtension.php](../../src/Form/Extension/PlainTextExtension.php) : le filtre de tous les textes.
- [tests/Form/PhoneTransformerTest.php](../../tests/Form/PhoneTransformerTest.php) : la conversion testée seule.
- [tests/Controller/RegistrationControllerTest.php](../../tests/Controller/RegistrationControllerTest.php) : les saisies altérées, envoyées par le formulaire.

## Comment lire ce code

### Les trois formes d'une donnée

Form garde chaque valeur sous trois formes :

| Forme | Méthode pour la lire | Pour le téléphone |
|---|---|---|
| **Modèle** : celle de votre objet | `getData()` | `+33612345678` |
| **Normalisée** : intermédiaire | `getNormData()` | `+33612345678` |
| **Vue** : celle de la page | `getViewData()` | `06 12 34 56 78` |

Deux sortes de transformateurs relient ces formes. Un _model transformer_ passe du modèle à la forme normalisée, un _view transformer_ de la forme normalisée à la vue. Ce projet n'utilise que des _view transformers_ : les deux premières formes sont donc toujours identiques. La forme intermédiaire sert surtout aux champs complexes, comme une date saisie dans trois listes déroulantes.

### `PhoneTransformer`

`reverseTransform()` travaille en quatre temps :

1. Une valeur vide donne `null` : le téléphone est facultatif.
2. Les séparateurs sont retirés : espaces, y compris insécables, points et tirets.
3. `+33` au début redevient `0`.
4. Le résultat doit être un `0`, un chiffre de 1 à 9, puis huit chiffres. Sinon, la méthode lève `TransformationFailedException`.

`06 12 34 56 78`, `06.12.34.56.78`, `0612345678` et `+33 6 12 34 56 78` donnent tous `+33612345678`. Un numéro britannique est refusé : ce projet ne traite que les numéros français.

**L'exception ne s'affiche pas.** Form l'attrape et marque le champ en erreur, avec le texte de l'option `invalid_message`. Le message de l'exception est destiné aux développeurs.

`transform()` fait le chemin inverse. Elle sert quand un objet déjà rempli est affiché dans un formulaire, mais aussi **à chaque envoi** : une fois la saisie convertie, Form recalcule la forme affichée à partir de la valeur obtenue. Si la page revient avec une erreur, ce que montre le champ dépend donc de sa propre conversion :

| Téléphone envoyé | Autre erreur | Le champ réaffiche | Pourquoi |
|---|---|---|---|
| `06.12.34.56.78` | Nom vide | `06 12 34 56 78` | La conversion a réussi : `transform()` a réécrit le numéro |
| `06.12` | Aucune | `06.12` | La conversion a échoué : Form garde le texte reçu |

[PhoneTransformerTest](../../tests/Form/PhoneTransformerTest.php) est un test unitaire : il écrit `new PhoneTransformer()` et appelle les deux méthodes, sans Symfony ni base.

### `PhoneType`

```php
class PhoneType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->addViewTransformer(new PhoneTransformer());
    }
    // configureOptions() : invalid_message
    public function getParent(): string
    {
        return TelType::class;
    }
}
```

`getParent()` ne désigne pas la classe PHP parente, qui est `AbstractType`. Elle désigne le **type de champ** dont on reprend le comportement. `TelType` affiche `<input type="tel">`, qui ouvre un clavier numérique sur un téléphone, et il a lui-même `TextType` pour parent.

Pourquoi un type, plutôt qu'un transformateur ajouté dans `RegistrationType` ? Parce qu'un type se réutilise : un autre formulaire écrirait `PhoneType::class` et aurait la conversion, le message et le bon clavier.

### `StrictIntegerTransformer` : plusieurs transformateurs à la suite

La [fiche 2](02-types-de-champs.md#quand-la-supposition-ne-suffit-pas) a montré le défaut d'`IntegerType` : `2,9` devenait 2. Le correctif s'ajoute sur un seul champ, à la fin de `buildForm()` :

```php
$builder->get('companions')->addViewTransformer(new StrictIntegerTransformer());
```

Le champ a maintenant deux transformateurs : celui d'`IntegerType`, puis le nôtre. L'ordre d'exécution dépend du sens :

| Sens | Ordre |
|---|---|
| Vers la page | Dans l'ordre d'ajout : `IntegerType`, puis `StrictIntegerTransformer` |
| Depuis la saisie | Dans l'ordre inverse : `StrictIntegerTransformer`, puis `IntegerType` |

À la réception, le nôtre voit donc le texte brut en premier. Si ce texte n'est pas fait de chiffres, il lève l'exception, et `IntegerType` n'est jamais appelé. Sinon, il le rend **sans le modifier** : c'est un filtre, pas une conversion.

Il laisse passer `-1` et `4`, qui sont bien des nombres entiers. Les refuser est le travail de `Range`, dans la validation. Chaque étape a sa question : « est-ce un nombre entier ? », puis « est-il acceptable ? ».

### `PlainTextExtension` : une règle pour tous les champs texte

Un texte reçu peut contenir des octets qu'aucun clavier ne produit : un **octet nul** (`\0`), un caractère de contrôle, ou une suite d'octets qui n'est pas de l'UTF-8. [PlainTextTransformer](../../src/Form/PlainTextTransformer.php) les refuse, avec le message `Ce champ contient des caractères non autorisés.`

Il aurait fallu l'ajouter à la main sur chaque champ texte, et penser à le faire à chaque nouveau champ. Une **extension de type** s'en charge :

```php
final class PlainTextExtension extends AbstractTypeExtension
{
    public static function getExtendedTypes(): iterable
    {
        return [TextType::class, TextareaType::class];
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->addViewTransformer(new PlainTextTransformer(
            $builder->getType()->getInnerType() instanceof TextareaType,
        ));
    }
}
```

`getExtendedTypes()` dit quels types sont concernés. Leurs **enfants** le sont aussi : `EmailType`, `TelType`, et donc notre `PhoneType`, ont `TextType` pour parent. L'argument du transformateur autorise les retours à la ligne et les tabulations dans une zone de texte seulement.

**Attention à la portée.** Aucun formulaire ne mentionne cette classe. L'autoconfiguration l'enregistre parce qu'elle étend `AbstractTypeExtension`, et elle agit sur **tous les champs texte de l'application** : ceux de l'inscription, ceux de l'annulation, et ceux des formulaires qui seront écrits plus tard. C'est le but, mais quelqu'un qui ne lit que `RegistrationType` ne peut pas le deviner. Deux moyens de le découvrir : le dossier `src/Form/Extension/`, et la liste « Type extensions » de `debug:form`.

Pour le téléphone, l'ordre inverse joue encore : `PhoneTransformer` passe avant le filtre. Un numéro qui contient un octet nul est donc refusé en tant que numéro, avec `Ce numéro de téléphone n'est pas valide.`

`TextareaType` a lui aussi `TextType` pour parent. Le citer en plus ajoute le filtre deux fois à la zone de commentaire. C'est sans conséquence, puisqu'un filtre ne modifie rien.

### Pourquoi l'octet nul et l'UTF-8 invalide comptent

Les tests tournent sur SQLite, le site sur PostgreSQL. Sur ces octets, les deux moteurs ne réagissent pas pareil. L'essai a consisté à enregistrer une inscription directement par Doctrine, sans formulaire donc sans filtre :

| Nom enregistré | SQLite | PostgreSQL, par `pdo_pgsql` |
|---|---|---|
| `L`, octet nul, `a Martin` | Gardé en entier | **Coupé** : la base contient `L`, sans aucune erreur |
| `L`, octet `E9`, `a` (UTF-8 invalide) | Gardé tel quel | Refusé : `invalid byte sequence for encoding "UTF8"`, donc une erreur 500 sur le site |

PostgreSQL ne sait pas stocker un octet nul dans un texte. Sa bibliothèque cliente, écrite en C, considère même cet octet comme la **fin** du texte : ce qui suit n'atteint jamais la base. SQLite, lui, enregistre les octets sans les regarder.

Le premier cas est le plus gênant, parce qu'il est silencieux : la donnée enregistrée n'est pas celle qui a été validée. Et un test sur SQLite n'en montrerait rien. Arrêter ces saisies dans le formulaire donne le même résultat sur les deux moteurs : un 422 et un message. Les cas `nom avec octet nul` et `nom en UTF-8 invalide` de [RegistrationControllerTest](../../tests/Controller/RegistrationControllerTest.php) le vérifient.

## Commandes officielles utilisées

Aucune commande ne génère un transformateur ni une extension de type : ces classes sont écrites à la main.

```bash
php bin/console debug:form 'App\Form\PhoneType'
```

Montre les types parents de `PhoneType`, ses options et les extensions qui s'appliquent à lui.

```bash
php bin/console debug:container --tag=form.type_extension
```

Liste les extensions enregistrées. `PlainTextExtension` y figure à côté de celles de Symfony.

```bash
php bin/phpunit tests/Form/PhoneTransformerTest.php
```

Lance les tests du transformateur seul.

## À retenir

- Modèle, normalisée, vue : trois formes d'une même valeur, reliées par des transformateurs.
- À la réception, les transformateurs s'exécutent dans l'ordre inverse de leur ajout.
- Un transformateur refuse avec une exception ; la personne lit `invalid_message`.
- Le transformateur dit si la valeur a un sens ; la validation dit si elle est acceptable.
- Une extension de type agit sur toute l'application, sans être citée nulle part.
- SQLite accepte des octets que PostgreSQL coupe ou refuse : il faut les arrêter avant la base.

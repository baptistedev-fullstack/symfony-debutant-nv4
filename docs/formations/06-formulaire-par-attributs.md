# 6. Un formulaire décrit par des attributs

## Ce que c'est

Depuis Symfony 8.2, une classe de données peut **être** son propre formulaire. On la marque avec `#[AsFormType]`, et chaque propriété qui doit devenir un champ avec `#[FormField]`. Il n'y a plus de classe `...Type` à écrire.

Ce projet a un formulaire de chaque sorte :

| | Inscription | Annulation |
|---|---|---|
| Données | `RegistrationData` | `CancellationData` |
| Description du formulaire | `RegistrationType` | `CancellationData`, la même classe |
| Nombre de classes | 2 | 1 |

## Pourquoi ça existe

Le formulaire d'annulation a deux champs : une référence et une adresse email. Une classe de données et une classe de formulaire se répéteraient presque mot pour mot. Les attributs rassemblent tout au même endroit : pour chaque propriété, le champ, son libellé, ses règles et son nettoyage.

## Où le voir dans ce projet

- [src/Registration/CancellationData.php](../../src/Registration/CancellationData.php) : les données et le formulaire.
- [src/Controller/CancellationController.php](../../src/Controller/CancellationController.php) : son utilisation.
- [templates/cancellation/new.html.twig](../../templates/cancellation/new.html.twig) : son affichage, identique à celui d'un autre formulaire.
- [src/Form/RegistrationType.php](../../src/Form/RegistrationType.php) : l'autre écriture, pour comparer.
- [config/packages/form.yaml](../../config/packages/form.yaml) : le jeton CSRF des formulaires classiques.
- [tests/Controller/CancellationControllerTest.php](../../tests/Controller/CancellationControllerTest.php) : l'annulation, testée.

## Comment lire ce code

### Trois couches sur une propriété

```php
#[FormField(type: TextType::class, options: [
    'label' => 'Référence',
    'help' => 'Indiquée sur la page de confirmation de votre inscription.',
    'required' => true,
    'attr' => ['maxlength' => 36, 'autocomplete' => 'off', 'spellcheck' => 'false'],
    'invalid_message' => PlainTextTransformer::MESSAGE,
])]
#[Assert\Sequentially([
    new Assert\NotBlank(message: 'Indiquez votre référence.'),
    new Assert\Uuid(versions: [Assert\Uuid::V4_RANDOM], message: 'Cette référence n\'est pas valide.'),
])]
public ?string $reference = null {
    set(?string $value) => null === $value ? null : mb_trim($value);
}
```

De haut en bas :

1. `#[FormField]` décrit le **champ**. Ses options sont celles qu'on passerait à `add()`. Sans `type`, Symfony devinerait.
2. `#[Assert\...]` décrit les **règles**, comme dans [la fiche 4](04-validation.md).
3. Le _property hook_ décrit le **nettoyage**, comme dans [la fiche 3](03-objet-de-saisie-et-entite.md).

Sur la classe, `#[AsFormType(options: [...])]` reçoit les options du formulaire entier : ce qu'un `...Type` mettrait dans `configureOptions()`. `data_class` n'y figure pas, puisque la classe se désigne elle-même.

### L'utiliser

```php
$form = $this->createForm(CancellationData::class, $data);
```

Le nom de la classe de données remplace celui du type. Tout le reste est identique : `handleRequest()`, `isSubmitted()`, `isValid()`, le template et le thème. En coulisse, Symfony construit un vrai type de formulaire à partir des attributs, au moment où il compile son conteneur. `php bin/console debug:form` le range sous « Data class form types ».

### Chercher, puis refuser sans rien révéler

Une fois la saisie valide, [CancellationController](../../src/Controller/CancellationController.php) cherche l'inscription avec les **deux** critères dans une seule requête :

```php
$registration = $manager->getRepository(Registration::class)->findOneBy([
    'reference' => Uuid::fromString($data->reference),
    'email' => $data->email,
]);

if (null === $registration) {
    $form->addError(new FormError(self::NO_MATCH));
} else {
```

`addError()` ajoute une erreur **après** la validation. Le formulaire devient alors invalide, et `render()` répond 422, comme pour toute autre erreur. Le message, `Aucune inscription ne correspond à ces informations.`, est volontairement le même dans tous les cas : [la fiche 7](07-concurrence-et-donnees-personnelles.md#des-messages-qui-ne-révèlent-rien) explique pourquoi.

### Préremplir depuis l'adresse

La page de confirmation contient un lien vers `/annulation?reference=...`. Le contrôleur lit ce paramètre pour éviter à la personne de recopier 36 caractères :

```php
if ($request->isMethod('GET')) {
    $data->reference = $this->referenceFromQuery($request);
}
```

Un paramètre d'adresse vient de l'extérieur, comme une saisie. `referenceFromQuery()` ignore donc un tableau, un texte de plus de 100 octets, de l'UTF-8 invalide ou un caractère de contrôle. Le reste est affiché dans le champ, échappé par Twig, et sera validé à l'envoi. `testJunkReferenceInTheUrlIsDisplayedEscaped()` essaie avec une balise `<script>`.

Un `GET` ne supprime jamais rien : il ne fait que remplir un champ. La suppression demande un `POST`, avec l'adresse email et un jeton CSRF. C'est une règle générale : un lien peut être ouvert par un robot ou par un aperçu de messagerie, sans que personne ait cliqué.

### Deux formulaires, deux jetons CSRF

Le niveau précédent a expliqué [ce qu'est une attaque CSRF](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/06-validation-et-csrf.md#ce-quest-une-attaque-csrf) et les deux sortes de jetons. Ce projet a la surprise d'utiliser les deux, sans l'avoir demandé.

Comparez les champs cachés des deux pages :

```html
<input type="hidden" id="registration__token" name="registration[_token]" data-controller="csrf-protection" value="csrf-token" />
<input type="hidden" id="cancellation_data__token" name="cancellation_data[_token]" data-controller="csrf-protection" value="614a5373fc27f9.rWqbVOtF..." />
```

La seconde valeur, raccourcie ici, change à chaque affichage. Ce qui a été observé sur le site :

| | `/inscription` | `/annulation` |
|---|---|---|
| Identifiant du jeton | `submit` | `cancellation_data`, le nom du formulaire |
| Valeur dans la page | `csrf-token`, la même pour tous | Longue et aléatoire |
| Où est la référence | Nulle part : jeton **sans état** | Dans la **session**, sous la clé `_csrf/cancellation_data` |
| Cookie posé à la première visite | Aucun | `PHPSESSID` |
| Ce qui est vérifié | La forme du jeton, puis l'origine de la requête (`Origin`, `Sec-Fetch-Site` ou `Referer`) | La valeur du jeton, comparée à celle de la session |
| Envoi sans cookie | Accepté, si la forme et l'origine sont bonnes | Refusé : `Le formulaire a expiré, réessayez.` |

La **forme** du jeton sans état : il doit valoir `csrf-token`, ou compter au moins 24 caractères. Une valeur plus courte, comme `court`, est refusée même si l'origine est bonne. Ce premier contrôle ne prouve rien à lui seul, puisque `csrf-token` est public : c'est l'origine qui protège. Les deux refus donnent le même message, celui de l'option `csrf_message` vue dans [la fiche 1](01-cycle-de-vie-dun-formulaire.md#les-erreurs-du-formulaire-entier).

**D'où vient la différence ?** [config/packages/form.yaml](../../config/packages/form.yaml) contient `token_id: submit`. Symfony donne ce réglage aux classes de formulaire **de l'application**, celles qui implémentent `FormTypeInterface`, comme `RegistrationType`. `CancellationData` n'implémente pas cette interface : c'est une classe ordinaire avec un attribut. Elle ne reçoit pas le réglage, et son jeton prend le nom du formulaire. Or `cancellation_data` ne figure pas dans `stateless_token_ids` : Symfony utilise alors le jeton classique, gardé en session.

Les deux protections sont valables. La différence a des effets concrets :

- Ouvrir `/annulation` pour la première fois démarre une session et pose un cookie. `/inscription` n'en pose pas.
- Si la session expire entre l'affichage et l'envoi, l'annulation est refusée et il faut recommencer.
- Pour écrire à la main une requête vers `/annulation`, il faut d'abord charger la page et garder son cookie. Le script [tests/concurrence.sh](../../tests/concurrence.sh) peut s'en passer, parce qu'il ne vise que `/inscription`.

Pour aligner les deux, il suffirait d'ajouter `'csrf_token_id' => 'submit'` aux options de `#[AsFormType]`. Ce projet garde le comportement par défaut, pour qu'on puisse observer les deux.

Pour le voir, ouvrez une **fenêtre de navigation privée**, ou supprimez d'abord les cookies du site. Dans les outils de développement, onglet réseau, chargez `/inscription`, puis `/annulation` : l'en-tête `Set-Cookie` n'apparaît que sur la seconde. Rechargez `/annulation` : il n'y est plus. Le navigateur a renvoyé le cookie, la session est la même, et Symfony n'a rien de nouveau à poser.

### Quand choisir l'un ou l'autre

| Situation | Choix |
|---|---|
| Quelques champs, fixes, pour un seul usage | `#[AsFormType]` |
| Une même classe de données pour plusieurs formulaires | Une classe `...Type` par formulaire |
| Des champs qui dépendent de la situation : un utilisateur, une option | Une classe `...Type`, dont `buildForm()` est du vrai code |
| Un service nécessaire pour construire le formulaire | Une classe `...Type`, qui le reçoit par son constructeur |
| Une classe de données sans aucun lien avec Symfony Form | Une classe `...Type` |

Le formulaire d'inscription illustre la limite. `RegistrationType` ajoute un transformateur au champ `companions` en appelant `addViewTransformer()` dans `buildForm()`. `#[FormField]` ne reçoit qu'un type, des options et un nom : il n'offre aucun endroit où faire cet appel. Il faudrait d'abord créer un type sur mesure, comme `PhoneType`, et le donner à `#[FormField]`.

## Commandes officielles utilisées

Aucune commande ne génère une classe marquée `#[AsFormType]` avec la version de MakerBundle utilisée ici : `CancellationData` est écrite à la main.

```bash
php bin/console make:controller CancellationController --no-template
```

Crée le contrôleur, ensuite réécrit.

```bash
php bin/console debug:form 'App\Registration\CancellationData'
php bin/console debug:validator 'App\Registration\CancellationData'
php bin/console debug:config framework csrf_protection
```

Dans l'ordre : le type construit à partir des attributs, les règles de la classe, et la liste des jetons sans état, où `cancellation_data` est absent.

## À retenir

- `#[AsFormType]` et `#[FormField]` réunissent les données, les champs et les règles dans une classe.
- On passe le nom de cette classe à `createForm()` ; le reste ne change pas.
- `addError()` ajoute une erreur trouvée après la validation.
- Un `GET` peut préremplir, jamais supprimer.
- Le formulaire par attributs n'a pas reçu le jeton sans état : le sien est en session, et pose un cookie.
- Dès que la construction du formulaire demande du code, une classe `...Type` s'impose.

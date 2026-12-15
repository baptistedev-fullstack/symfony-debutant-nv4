# 2. Les types de champs

## Ce que c'est

Un **type de champ** est une classe PHP qui sait afficher un champ et lire sa valeur. `TextType` donne un champ texte, `EmailType` un champ email, `IntegerType` un nombre, `EnumType` une liste déroulante.

Un **type de formulaire** est une classe du même genre, qui réunit plusieurs champs. Dans ce projet, c'est `RegistrationType`. Symfony ne fait pas de différence entre les deux : un formulaire est un champ qui en contient d'autres.

Chaque champ reçoit des **options** : son libellé, son texte d'aide, s'il est obligatoire, son message d'erreur.

## Pourquoi ça existe

Un champ, c'est plus qu'une balise `<input>`. Il faut choisir la bonne balise, écrire la valeur de départ, relire la valeur envoyée, la convertir, afficher l'erreur. Le type rassemble tout cela en un mot, réutilisable.

Décrire le formulaire dans une classe, et non dans le template, a un autre avantage : le HTML et la lecture de la requête viennent de la même source. Un champ ajouté à `RegistrationType` apparaît dans la page et il est lu au retour, sans rien écrire d'autre.

## Où le voir dans ce projet

- [src/Form/RegistrationType.php](../../src/Form/RegistrationType.php) : les huit champs et leurs options.
- [src/Registration/RegistrationData.php](../../src/Registration/RegistrationData.php) : les types PHP et les contraintes que Symfony lit pour deviner.
- [src/Registration/TicketType.php](../../src/Registration/TicketType.php) : l'enum de la liste déroulante. Malgré son nom, ce n'est pas un type de formulaire.
- [src/Form/StrictIntegerTransformer.php](../../src/Form/StrictIntegerTransformer.php) : la correction du champ nombre.
- [templates/registration/new.html.twig](../../templates/registration/new.html.twig) : l'affichage du formulaire.
- [templates/form/theme.html.twig](../../templates/form/theme.html.twig) et [config/packages/twig.yaml](../../config/packages/twig.yaml) : le thème, et sa déclaration.
- [tests/Form/ThemeTest.php](../../tests/Form/ThemeTest.php) : les attributs d'accessibilité, testés.

## Comment lire ce code

### Le point de départ : `make:form`

`make:form` a lu les propriétés publiques de `RegistrationData` et a produit ceci :

```php
$builder
    ->add('fullName')
    ->add('email')
    ->add('phone')
    ->add('ticket')
    ->add('studentCard')
    ->add('companions')
    ->add('comment')
    ->add('acceptTerms')
;
```

Huit champs, sans type ni option. Ce code marche déjà, parce que Symfony devine. Le reste de [RegistrationType](../../src/Form/RegistrationType.php) a été ajouté ensuite : les libellés en français, les aides, les messages, et les types que Symfony ne trouve pas.

`configureOptions()` contient `'data_class' => RegistrationData::class`. Cette ligne relie le formulaire à la classe : chaque champ lit et écrit la propriété du même nom, et Symfony sait où chercher pour deviner.

### Les options d'un champ

```php
->add('phone', PhoneType::class, [
    'label' => 'Téléphone',
    'required' => false,
    'help' => 'Facultatif. Exemple : 06 12 34 56 78.',
])
```

Deux champs ont une aide qui compte : la carte étudiante dit d'avance le format attendu, et la case des conditions précise ce qui est accepté (le projet est un exercice, aucune donnée n'est utilisée).

Les trois arguments de `add()` sont le nom de la propriété, le type, et les options. `null` à la place du type veut dire « devine ».

| Option | Effet |
|---|---|
| `label` | Le texte de la balise `<label>`. Sans elle, Symfony l'écrit d'après le nom : `Full name` |
| `help` | Un texte d'aide, lié au champ par `aria-describedby` |
| `required` | Ajoute l'attribut HTML `required`. **Ne vérifie rien côté serveur** |
| `attr` | Des attributs HTML quelconques, ici `maxlength` |
| `invalid_message` | Le message quand la valeur reçue ne peut pas être convertie |
| `placeholder` | Pour une liste, la ligne vide du haut. `false` : aucune |
| `choice_label` | Pour une liste, le texte de chaque choix |

### Ce que Symfony devine

Quand le type vaut `null`, Symfony interroge plusieurs **devineurs** (_type guessers_), que `php bin/console debug:form` liste à la fin. Chacun propose un type avec un degré de confiance, et la proposition la plus sûre gagne. Pour ce projet :

| Champ | Ce que Symfony lit | Type trouvé |
|---|---|---|
| `ticket` | Le type PHP `?TicketType`, un enum | `EnumType`, une liste déroulante |
| `companions` | Le type PHP `?int` | `IntegerType`, un nombre |
| `acceptTerms` | Le type PHP `bool` et la contrainte `IsTrue` | `CheckboxType`, une case à cocher |
| `fullName`, `studentCard` | Rien d'utile | `TextType`, le choix par défaut |

Il devine aussi `required`, à partir de `NotNull`, `NotBlank` ou `IsTrue`, et pour un champ texte l'attribut `maxlength`, à partir de `Length`.

Pour `ticket`, la liste devinée affiche les noms des cas de l'enum : `Regular` et `Student`. L'option `choice_label` les remplace par le résultat de `label()`, dans [src/Registration/TicketType.php](../../src/Registration/TicketType.php) : `Tarif normal` et `Tarif étudiant`. La valeur envoyée reste `regular` ou `student`.

### Quand la supposition ne suffit pas

Deviner est commode, mais il faut vérifier le résultat. Ce projet a rencontré trois limites.

**1. `Sequentially` cache les contraintes.** Les contraintes de `fullName` et de `email` sont rangées dans un `#[Assert\Sequentially([...])]`, pour n'afficher qu'un message à la fois (voir [la fiche 4](04-validation.md)). Le devineur regarde les contraintes posées sur la propriété, sans ouvrir celles qui en contiennent d'autres. Il ne voit donc ni `Email`, ni `NotBlank`, ni `Length`. Livré à lui-même, il donnerait à `email` un simple champ texte, facultatif et sans limite de longueur. Les trois informations sont donc écrites à la main :

```php
// Type écrit : Sequentially masque Email au devineur de types.
->add('email', EmailType::class, [
    'label' => 'Adresse email',
    'required' => true,
    'attr' => ['maxlength' => 180],
    'invalid_message' => self::INVALID,
])
```

Pour `studentCard`, `Assert\When` cache de la même façon le `NotBlank` et la `Regex` qu'il contient. Ici, cela tombe bien : le champ n'est pas toujours obligatoire, et le HTML ne doit pas l'exiger.

**2. Écrire le type arrête toutes les suppositions.** `comment` a une contrainte `Length(max: 500)` visible. Mais son type est écrit, `TextareaType::class`, parce que Symfony aurait choisi un champ d'une ligne. Dès que le type est écrit, Symfony ne devine plus rien pour ce champ, pas même `maxlength`. La zone de texte n'a donc pas de limite dans le navigateur : c'est le serveur qui refuse le 501e caractère.

**3. Le bon type peut être trop tolérant.** `IntegerType` est le bon choix pour `companions`. Pourtant, avant une correction, envoyer `2,9` passait la validation et enregistrait **2** accompagnants. Aucune erreur, juste un autre nombre que celui demandé.

La cause : `IntegerType` lit le nombre selon l'écriture anglaise, où le séparateur décimal est le point. Il refuse `2.9`, qui contient ce point. Mais `2,9` n'en contient pas : il franchit ce contrôle, sa virgule est ensuite changée en point, et le résultat, 2,9, est tronqué en 2. L'essai avec `IntegerType` seul :

| Texte envoyé | `IntegerType` seul | Avec `StrictIntegerTransformer` |
|---|---|---|
| `3` | 3 | 3 |
| `2,9` | **2** | Refusé |
| `0,5` | **0** | Refusé |
| `1e1` | **10** | Refusé |
| `2.9` | Refusé | Refusé |
| `abc` | Refusé | Refusé |

[src/Form/StrictIntegerTransformer.php](../../src/Form/StrictIntegerTransformer.php) corrige cela : il n'accepte que des chiffres, avec un signe moins éventuel, et passe avant la conversion de `IntegerType`. La [fiche 5](05-transformateurs-et-types-sur-mesure.md) explique comment il se branche.

Un navigateur aurait sans doute bloqué cette saisie dans son champ nombre. Mais une requête envoyée sans la page passe à côté, et un serveur ne doit pas enregistrer une valeur différente de celle qu'il a reçue.

### Afficher le formulaire

[templates/registration/new.html.twig](../../templates/registration/new.html.twig) tient en quatre lignes :

```twig
{{ form_start(form) }}
    {{ form_widget(form) }}
    <button type="submit">M'inscrire</button>
{{ form_end(form) }}
```

- `form_start()` ouvre la balise `<form>`.
- `form_widget(form)` écrit **tout** : les erreurs du formulaire entier, puis chaque champ avec son libellé, ses erreurs et son aide, et le champ caché du jeton CSRF.
- Le bouton est écrit dans le template, parce que son texte appartient à la page.
- `form_end()` ajoute les champs oubliés, s'il y en a, et ferme la balise.

**Le piège : les erreurs générales en double.** On trouve souvent, dans des exemples, `form_errors(form)` juste avant `form_widget(form)`. C'était le cas dans ce projet, et `Le formulaire a expiré, réessayez.` apparaissait deux fois. La raison est dans le thème de Symfony : pour le formulaire principal, `form_widget()` appelle déjà `form_errors()`. Il faut donc choisir : `form_widget(form)` seul, ou bien `form_errors(form)` suivi de chaque champ écrit un par un avec `form_row()`. `testBadCsrfTokenIsRefusedInFrench()` compte les messages, et exige qu'il n'y en ait qu'un.

### Le thème

Un **thème** de formulaire est un template qui contient le HTML de chaque morceau : une ligne, un libellé, une erreur. Symfony en fournit un, `form_div_layout.html.twig`. Ce projet le complète avec [templates/form/theme.html.twig](../../templates/form/theme.html.twig), déclaré une seule fois dans [config/packages/twig.yaml](../../config/packages/twig.yaml) :

```yaml
twig:
    form_themes: ['form/theme.html.twig']
```

Il s'applique ainsi aux deux formulaires du site. La ligne `{% extends 'form_div_layout.html.twig' %}` garde tout le thème de Symfony, et seuls deux blocs sont remplacés :

| Bloc | Ce qu'il change |
|---|---|
| `form_row_render` | La `<div>` de chaque champ reçoit la classe `field`, avec `field-invalid` en cas d'erreur et `field-checkbox` pour une case. [public/css/app.css](../../public/css/app.css) s'en sert |
| `form_errors` | Chaque erreur commence par le texte `Erreur :`. Pour le formulaire entier, la liste porte `role="alert"` : un lecteur d'écran l'annonce tout de suite |

Le mot `Erreur :` compte autant que le cadre rouge : une personne qui ne distingue pas cette couleur doit comprendre aussi.

### Les attributs ARIA, offerts par Symfony

Les attributs **ARIA** décrivent une page aux lecteurs d'écran. Voici le champ de la carte étudiante après une erreur, remis en forme :

```html
<div class="field field-invalid">
    <label for="registration_studentCard">Numéro de carte étudiante</label>
    <ul class="form-errors">
        <li id="registration_studentCard_error1"><span class="error-label">Erreur :</span> Indiquez votre numéro de carte étudiante.</li>
    </ul>
    <input type="text" id="registration_studentCard" name="registration[studentCard]"
           aria-describedby="registration_studentCard_help registration_studentCard_error1" aria-invalid="true" />
    <div id="registration_studentCard_help" class="help-text">Uniquement pour le tarif étudiant : 8 à 12 lettres majuscules ou chiffres.</div>
</div>
```

- `aria-invalid="true"` dit que la valeur est refusée.
- `aria-describedby` donne les identifiants des textes qui expliquent le champ : l'aide et l'erreur. Le lecteur d'écran les lit quand on arrive sur le champ.

Symfony calcule ces attributs dans le bloc `form_row` de son thème, puis appelle `form_row_render` pour le HTML. C'est pour cela que ce projet remplace `form_row_render` et **pas** `form_row` : redéfinir le second ferait perdre les attributs, sans aucun message d'erreur. Le bloc `form_errors` a la même contrainte : il doit garder les identifiants `..._error1`, que `aria-describedby` cite. [tests/Form/ThemeTest.php](../../tests/Form/ThemeTest.php) suit ces liens et vérifie qu'ils mènent au bon texte.

## Commandes officielles utilisées

```bash
php bin/console make:form RegistrationType '\App\Registration\RegistrationData'
```

Génère la classe du formulaire avec un champ par propriété. Le second argument accepte une entité, ou n'importe quelle classe donnée avec son nom complet.

```bash
php bin/console debug:form
php bin/console debug:form 'App\Form\RegistrationType'
```

La première commande liste tous les types disponibles, les extensions et les devineurs. La seconde montre les options d'un type, et celles que le projet a modifiées.

```bash
php bin/console lint:twig templates
```

Vérifie la syntaxe des templates, thème compris.

## À retenir

- `make:form` donne un point de départ ; libellés, aides et messages restent à écrire.
- Symfony devine d'après le type PHP et les contraintes, mais pas à travers `Sequentially` ni `When`.
- Écrire le type d'un champ arrête toutes les suppositions pour ce champ.
- Un type deviné se vérifie avec des valeurs inattendues : `2,9` devenait 2.
- `required` ne protège rien : il n'existe que dans le navigateur.
- `form_widget(form)` affiche déjà les erreurs générales.
- Un thème remplace le moins de blocs possible, pour garder les attributs ARIA de Symfony.

# 1. Le cycle de vie d'un formulaire

## Ce que c'est

Le composant **Form** de Symfony prend en charge un formulaire du début à la fin : il l'affiche, lit ce que le navigateur renvoie, range les valeurs dans un objet PHP, vérifie ces valeurs, et réaffiche le tout avec les erreurs si besoin.

Un formulaire traverse toujours les mêmes étapes :

| Étape | Méthode | Ce qui se passe |
|---|---|---|
| Création | `createForm()` | Symfony assemble les champs et les relie à un objet |
| Lecture de la requête | `handleRequest()` | Si le formulaire a été envoyé, les valeurs sont converties, rangées dans l'objet, puis validées |
| Envoyé ? | `isSubmitted()` | Vrai si la requête contenait ce formulaire |
| Correct ? | `isValid()` | Vrai s'il n'y a aucune erreur |
| Affichage | `render()` | Le formulaire devient du HTML, avec ses valeurs et ses erreurs |

Le [niveau précédent](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/05-crud-genere.md#le-formulaire-en-aperçu) l'a montré en aperçu, avec un formulaire généré. Ce niveau l'étudie pour lui-même.

## Pourquoi ça existe

Sans ce composant, chaque page devrait lire `$_POST`, convertir `"2"` en nombre, vérifier chaque valeur, garder la saisie en cas d'erreur, l'échapper dans le HTML, placer chaque message à côté du bon champ et se protéger du CSRF. Ce travail est le même pour tous les formulaires, et un oubli y devient facilement une faille.

Form le fait une fois pour toutes. Il reste à décrire ce qui est propre au projet : les champs, les règles et les messages.

## Où le voir dans ce projet

- [src/Controller/RegistrationController.php](../../src/Controller/RegistrationController.php) : le cycle complet, dans `new()`.
- [src/Form/RegistrationType.php](../../src/Form/RegistrationType.php) : la description des champs.
- [src/Registration/RegistrationData.php](../../src/Registration/RegistrationData.php) : l'objet qui reçoit la saisie.
- [templates/registration/new.html.twig](../../templates/registration/new.html.twig) : l'affichage.
- [tests/Controller/RegistrationControllerTest.php](../../tests/Controller/RegistrationControllerTest.php) : chaque issue possible, vue du navigateur.

## Comment lire ce code

### L'action `new()`, étape par étape

Dans [src/Controller/RegistrationController.php](../../src/Controller/RegistrationController.php), une seule méthode sert à afficher le formulaire et à le recevoir. La route accepte donc `GET` et `POST` :

```php
$form = $this->createForm(RegistrationType::class, new RegistrationData());
$form->handleRequest($request);

if ($form->isSubmitted() && $form->isValid()) {
    $registration = Registration::fromData($form->getData(), $now);
    $manager->persist($registration);
    $manager->flush();

    return $this->redirectToRoute('app_registration_show', [
        'reference' => $registration->getReference(),
    ], Response::HTTP_SEE_OTHER);
}

return $this->render('registration/new.html.twig', ['event' => $event, 'form' => $form]);
```

1. `createForm()` reçoit la description du formulaire, `RegistrationType`, et un objet `RegistrationData` neuf. Les valeurs de départ de cet objet remplissent les champs : `0` accompagnant et le tarif normal.
2. `handleRequest()` regarde la requête. Pour un `GET`, elle ne fait rien. Pour un `POST`, elle cherche les valeurs rangées sous le nom `registration`.
3. `isSubmitted()` puis `isValid()` : dans cet ordre, toujours. Un formulaire qui n'a pas été envoyé n'est ni valide ni invalide, et Symfony lève une erreur si on appelle `isValid()` avant l'envoi.
4. `getData()` rend l'objet `RegistrationData`, rempli et vérifié. C'est seulement là que l'entité est créée, voir [la fiche 3](03-objet-de-saisie-et-entite.md).
5. Dans tous les autres cas, `render()` affiche la page : une première visite, ou une saisie à corriger.

Avant ces lignes, l'action vérifie que les inscriptions sont ouvertes, avec l'heure donnée par `ClockInterface`. Le formulaire peut avoir été ouvert avant la clôture et envoyé après : la vérification a donc lieu à chaque requête, `POST` compris. `testSubmissionAfterClosingIsRefused()` rejoue ce cas, et attend un statut 403.

### Ce que le navigateur envoie vraiment

Le HTML produit donne à chaque champ un nom de la forme `registration[fullName]`. Au clic sur `M'inscrire`, le navigateur envoie une suite de paires nom et valeur. En clair :

```text
registration[fullName]=Léa Martin
registration[email]=lea@exemple.fr
registration[phone]=06.12.34.56.78
registration[ticket]=regular
registration[studentCard]=
registration[companions]=2
registration[comment]=
registration[acceptTerms]=1
registration[_token]=csrf-token
```

Trois choses à retenir de cette liste :

- **Tout est du texte.** `2` arrive comme la chaîne `"2"`, et le tarif comme la chaîne `"regular"`. La conversion en `int` et en `TicketType` est le travail du formulaire, voir [la fiche 5](05-transformateurs-et-types-sur-mesure.md).
- **Une case décochée n'envoie rien.** Si la case des conditions n'est pas cochée, la ligne `acceptTerms` est absente. Le formulaire en déduit `false`.
- **Rien n'oblige à passer par la page.** Une commande `curl` peut envoyer `ticket=vip` ou `companions=abc`. La page ne le permet pas, le protocole HTTP si.

Les tests couvrent ce dernier point. `submitForm()` agit comme un navigateur et refuse d'envoyer une valeur absente de la liste déroulante. La méthode `submitRaw()` de [RegistrationControllerTest](../../tests/Controller/RegistrationControllerTest.php) lit donc les valeurs du formulaire, les modifie, puis envoie la requête directement, comme le ferait une personne malveillante.

PHP range ces paires dans un tableau : les crochets de `registration[companions]` deviennent une clé. C'est pourquoi `handleRequest()` n'a qu'à chercher la clé `registration`. Ce nom vient de la classe : `RegistrationType`, sans son suffixe `Type`. Un `POST` vide, sans cette clé, n'est pas considéré comme un envoi du formulaire : la page est simplement affichée, avec un statut 200.

### Entre le texte reçu et l'objet rempli

Pendant `handleRequest()`, pour un formulaire envoyé, le travail se fait dans cet ordre :

1. **Contrôle du jeton CSRF** : s'il est faux, le formulaire reçoit une erreur, et la suite a lieu quand même.
2. **Nettoyage** : les espaces au début et à la fin de chaque texte sont retirés (option `trim`, active par défaut).
3. **Conversion** : chaque champ transforme son texte en valeur PHP. Une valeur impossible à convertir marque le champ en erreur.
4. **Écriture** : chaque valeur convertie est rangée dans la propriété du même nom de `RegistrationData`. Un champ en erreur n'écrit rien.
5. **Validation** : les contraintes de `RegistrationData` sont vérifiées, voir [la fiche 4](04-validation.md).

Les étapes 3 et 5 peuvent toutes les deux produire une erreur, pour des raisons différentes. `companions=abc` échoue à l'étape 3 : ce n'est pas un nombre. `companions=4` passe l'étape 3 et échoue à l'étape 5 : c'est un nombre, mais trop grand. Dans ce projet, la personne lit le même message, `Choisissez un nombre entre 0 et 3.`

### Deux réponses à un envoi : 303 ou 422

| Issue | Statut | Ce que fait le navigateur |
|---|---|---|
| Inscription enregistrée | **303 See Other** | Il demande la page `/inscription/{reference}` avec un `GET` |
| Saisie à corriger | **422 Unprocessable Content** | Il affiche la page reçue, avec les erreurs |
| Inscriptions closes | **403 Forbidden** | Il affiche `Les inscriptions sont closes.` |

Le 303 évite de renvoyer le formulaire en rechargeant la page : c'est le motif [Post/Redirect/Get](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/05-crud-genere.md#postredirectget-avec-un-303), vu au niveau précédent.

Le 422 n'est écrit nulle part dans ce projet. C'est `render()` qui le pose, quand un formulaire envoyé et invalide figure dans les paramètres du template : voir [Le 422](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/06-validation-et-csrf.md#le-422).

### La saisie n'est pas perdue

Après un 422, les champs gardent la saisie, sans une ligne de code dans le template. L'objet `$form` passé à `render()` se souvient des valeurs envoyées et les réécrit dans le HTML, échappées. Une valeur correcte peut revenir sous une forme un peu différente : les espaces du bord ont disparu, et le téléphone `06.12.34.56.78` devient `06 12 34 56 78`. [La fiche 5](05-transformateurs-et-types-sur-mesure.md#phonetransformer) explique pourquoi. `testFieldsKeepTheirValuesAfterAnError()` vérifie que le nom et le commentaire sont toujours là quand l'email est refusé.

### Les erreurs du formulaire entier

Quelques erreurs ne concernent aucun champ. Le formulaire les porte lui-même, et elles s'affichent au-dessus des champs. Leurs messages par défaut sont en anglais : [src/Form/RegistrationType.php](../../src/Form/RegistrationType.php) les remplace tous, dans `configureOptions()`.

| Option | Situation | Message |
|---|---|---|
| `csrf_message` | La valeur du jeton ou l'origine de la requête est refusée | `Le formulaire a expiré, réessayez.` |
| `extra_fields_message` | La requête contient un champ inconnu | `Le formulaire est invalide.` |
| `invalid_message` | Le formulaire entier ne peut pas être converti | `Le formulaire est invalide.` |
| `post_max_size_message` | La requête dépasse la taille acceptée par PHP | `Le formulaire envoyé est trop volumineux.` |

Le dernier cas est particulier. Au-delà de `post_max_size`, 8 Mo dans l'image Docker de ce projet, PHP jette tout le contenu du `POST`. Sans ce contrôle, l'application croirait à un formulaire jamais envoyé. Form compare donc la taille annoncée par la requête à la limite, et ajoute l'erreur lui-même.

## Commandes officielles utilisées

```bash
php bin/console make:controller RegistrationController --no-template
```

Crée un contrôleur avec une action d'exemple qui répond en JSON. `--no-template` évite de créer un template. L'action a ensuite été remplacée par `new()` et `show()`. `HomeController` et `CancellationController` viennent de la même commande.

```bash
php bin/console debug:router
```

Liste les routes. `app_registration_new` et `app_cancellation_new` acceptent `GET|POST` : ce sont les deux pages à formulaire.

## À retenir

- `createForm()`, `handleRequest()`, `isSubmitted()`, `isValid()` : toujours dans cet ordre.
- Le navigateur n'envoie que du texte, une case décochée n'envoie rien, et n'importe qui peut envoyer n'importe quoi.
- Une erreur peut venir de la conversion ou de la validation ; la personne doit lire un message clair dans les deux cas.
- 303 après un succès, 422 après une erreur de saisie.
- Les messages du formulaire entier se règlent dans `configureOptions()`.

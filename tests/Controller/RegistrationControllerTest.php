<?php

namespace App\Tests\Controller;

use App\Entity\Registration;
use App\Registration\RegistrationData;
use App\Registration\TicketType;
use App\Repository\RegistrationRepository;
use App\Tests\ResetDatabaseTrait;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;

final class RegistrationControllerTest extends WebTestCase
{
    use ClockSensitiveTrait;
    use ResetDatabaseTrait;

    private KernelBrowser $client;
    private EntityManagerInterface $manager;

    protected function setUp(): void
    {
        static::mockTime('2030-06-01');
        $this->client = static::createClient();
        $this->resetDatabase();
        $this->manager = static::getContainer()->get(EntityManagerInterface::class);
    }

    /**
     * @return iterable<string, array{array<string, string>, string, bool}>
     */
    public static function invalidSubmissions(): iterable
    {
        yield 'nom vide' => [['fullName' => ''], 'Indiquez votre nom.', false];
        yield 'nom trop court' => [['fullName' => 'A'], 'Le nom doit contenir entre 2 et 100 caractères.', false];
        yield 'email vide' => [['email' => ''], 'Indiquez votre adresse email.', false];
        yield 'email mal formé' => [['email' => 'pas-un-email'], 'Cette adresse email n\'est pas valide.', false];
        yield 'téléphone trop court' => [['phone' => '06 12'], 'Ce numéro de téléphone n\'est pas valide.', false];
        yield 'tarif hors liste' => [['ticket' => 'vip'], 'Choisissez un tarif.', true];
        yield 'carte étudiante absente' => [['ticket' => 'student', 'studentCard' => ''], 'Indiquez votre numéro de carte étudiante.', false];
        yield 'carte étudiante mal formée' => [['ticket' => 'student', 'studentCard' => 'abc'], 'Le numéro contient 8 à 12 lettres majuscules ou chiffres.', false];
        yield 'accompagnants non numériques' => [['companions' => 'abc'], 'Choisissez un nombre entre 0 et 3.', true];
        yield 'accompagnants négatifs' => [['companions' => '-1'], 'Choisissez un nombre entre 0 et 3.', false];
        yield 'accompagnants vides' => [['companions' => ''], 'Choisissez un nombre entre 0 et 3.', false];
        yield 'trop d\'accompagnants' => [['companions' => '4'], 'Choisissez un nombre entre 0 et 3.', false];
        foreach (['1,5', '2,9', '3,7', '0,5', '1.5', '0.5', ' 1x', '1e1'] as $decimal) {
            yield 'accompagnants décimaux '.$decimal => [['companions' => $decimal], 'Choisissez un nombre entre 0 et 3.', true];
        }
        $unsafe = 'Ce champ contient des caractères non autorisés.';
        yield 'nom avec octet nul' => [['fullName' => "Lé\0a"], $unsafe, true];
        yield 'nom avec saut de ligne' => [['fullName' => "Léa\nMartin"], $unsafe, true];
        yield 'nom en UTF-8 invalide' => [['fullName' => "L\xE9a"], $unsafe, true];
        yield 'email en UTF-8 invalide' => [['email' => "l\xE9a@ex.fr"], $unsafe, true];
        yield 'email avec octet nul' => [['email' => "lea\0@ex.fr"], $unsafe, true];
        yield 'téléphone en UTF-8 invalide' => [['phone' => "06 12 34 56 7\xE9"], 'Ce numéro de téléphone n\'est pas valide.', true];
        yield 'téléphone avec octet nul' => [['phone' => "06 12\0 34 56 78"], 'Ce numéro de téléphone n\'est pas valide.', true];
        yield 'carte étudiante avec octet nul' => [['ticket' => 'student', 'studentCard' => "ABCD\01234"], $unsafe, true];
        yield 'commentaire avec octet nul' => [['comment' => "a\0b"], $unsafe, true];
        yield 'commentaire en UTF-8 invalide' => [['comment' => "a\xE9b"], $unsafe, true];
        yield 'commentaire avec caractère de contrôle' => [['comment' => "a\x07b"], $unsafe, true];
        yield 'commentaire trop long' => [['comment' => str_repeat('a', 501)], 'Le commentaire ne doit pas dépasser 500 caractères.', false];
        yield 'conditions refusées' => [['acceptTerms' => ''], 'Vous devez accepter les conditions.', true];
    }

    public function testHomeShowsTheEventAndRemainingSeats(): void
    {
        $this->client->request('GET', '/');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Soirée Symfony');
        $this->assertSelectorTextContains('body', '50 places restantes');
        $this->assertSelectorExists('a[href="/inscription"]');
    }

    public function testHomeShowsEventAndClosingDatesInParisTime(): void
    {
        $this->client->request('GET', '/');

        $this->assertSelectorTextContains('body', 'Le 14/06/2030 à 18:30.');
        $this->assertSelectorTextContains('body', 'Inscriptions ouvertes jusqu\'au 13/06/2030 à 23:59.');
    }

    public function testHomeHidesTheClosingDateWhenFullOrClosed(): void
    {
        $this->takeSeats(50);
        $this->client->request('GET', '/');
        $this->assertSelectorTextNotContains('body', 'Inscriptions ouvertes jusqu\'au');

        static::mockTime('2030-06-14');
        $this->client->request('GET', '/');
        $this->assertSelectorTextNotContains('body', 'Inscriptions ouvertes jusqu\'au');
    }

    public function testFormHelpTellsTheCardFormatAndWhatTermsMean(): void
    {
        $this->client->request('GET', '/inscription');

        $this->assertSelectorTextContains('body', 'Uniquement pour le tarif étudiant : 8 à 12 lettres majuscules ou chiffres.');
        $this->assertSelectorTextContains('body', 'Vous acceptez que ces informations servent à gérer votre inscription. Ce projet est un exercice : aucune donnée n\'est utilisée.');
    }

    public function testConfirmationPageShowsReservedSeatsAndNoPrivateData(): void
    {
        $this->submit(['ticket' => 'student', 'studentCard' => 'ABCD1234', 'companions' => '2', 'comment' => 'allergie secrète']);
        $this->assertResponseStatusCodeSame(303);
        $crawler = $this->client->followRedirect();

        $this->assertSame('3', trim($crawler->filterXPath('//dt[normalize-space()="Places réservées"]/following-sibling::dd[1]')->text()));
        $this->assertSelectorTextNotContains('body', 'allergie secrète');
        $this->assertSelectorTextNotContains('body', 'ABCD1234');
    }

    public function testRegistrationIsStampedWithTheCurrentTime(): void
    {
        static::mockTime('2030-06-01 10:20:30');
        $this->submit([]);

        $this->assertSame('2030-06-01 10:20:30', $this->onlyRegistration()->getCreatedAt()->format('Y-m-d H:i:s'));
    }

    public function testHomeCountsCompanionsAndSaysWhenFull(): void
    {
        $this->takeSeats(49);
        $this->client->request('GET', '/');
        $this->assertSelectorTextContains('body', '1 place restante');

        $this->takeSeats(1, 'autre@exemple.fr');
        $this->client->request('GET', '/');
        $this->assertSelectorTextContains('body', 'complet');
    }

    public function testHomeOfAClosedEventHasNoRegistrationLink(): void
    {
        static::mockTime('2030-06-14');
        $this->client->request('GET', '/');

        $this->assertSelectorTextContains('body', 'Les inscriptions sont closes.');
        $this->assertSelectorNotExists('a[href="/inscription"]');
    }

    public function testValidRegistrationIsSaved(): void
    {
        $this->submit(['fullName' => '  Léa Martin ', 'phone' => '06.12.34.56.78', 'companions' => '2']);

        $registration = $this->onlyRegistration();
        $this->assertResponseStatusCodeSame(303);
        $this->assertResponseRedirects('/inscription/'.$registration->getReference()->toRfc4122());
        $this->assertSame('+33612345678', $registration->getPhone());
        $this->assertSame('Léa Martin', $registration->getFullName());

        $this->client->followRedirect();
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Léa Martin');
        $this->assertSelectorTextContains('body', $registration->getReference()->toRfc4122());
        $this->assertSelectorTextContains('body', 'Tarif normal');
        $this->assertSelectorTextNotContains('body', 'lea@exemple.fr');
        $this->assertSelectorTextNotContains('body', '0612345678');
    }

    /**
     * @param array<string, string> $values
     */
    #[DataProvider('invalidSubmissions')]
    public function testInvalidSubmissionIsNotSaved(array $values, string $message, bool $raw): void
    {
        $raw ? $this->submitRaw($values) : $this->submit($values);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('body', $message);
        $this->assertSame(0, $this->manager->getRepository(Registration::class)->count([]));
    }

    public function testCommentKeepsLineBreaksAndTabs(): void
    {
        $this->submit(['comment' => "ligne 1\r\nligne 2\tfin"]);

        $this->assertResponseStatusCodeSame(303);
        // Symfony ramène les fins de ligne à \n.
        $this->assertSame("ligne 1\nligne 2\tfin", $this->onlyRegistration()->getComment());
    }

    public function testOversizedPostIsRefusedInFrench(): void
    {
        $crawler = $this->client->request('GET', '/inscription');
        $sent = $crawler->selectButton('M\'inscrire')->form()->getPhpValues();

        $this->client->request('POST', '/inscription', $sent, [], ['CONTENT_LENGTH' => 999999999]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('body', 'Le formulaire envoyé est trop volumineux.');
        $this->assertSelectorTextNotContains('body', 'uploaded');
        $this->assertSame(0, $this->manager->getRepository(Registration::class)->count([]));
    }

    public function testTamperedFormIsRefusedInFrench(): void
    {
        $this->submitRaw(['unknown' => 'x', 'comment' => '']);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('body', 'Le formulaire est invalide.');
        $this->assertSelectorTextNotContains('body', 'This ');
    }

    public function testBadCsrfTokenIsRefusedInFrench(): void
    {
        $this->submitRaw(['_token' => 'faux']);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('body', 'Le formulaire a expiré, réessayez.');
        $this->assertSelectorCount(1, '[role="alert"]');
        $this->assertSame(1, substr_count((string) $this->client->getResponse()->getContent(), 'Le formulaire a expiré, réessayez.'));
        $this->assertSame(0, $this->manager->getRepository(Registration::class)->count([]));
    }

    public function testFieldsKeepTheirValuesAfterAnError(): void
    {
        $this->submit(['fullName' => 'Léa Martin', 'email' => 'pas-un-email', 'comment' => 'À bientôt']);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorExists('input[name="registration[fullName]"][value="Léa Martin"]');
        $this->assertSelectorTextContains('textarea[name="registration[comment]"]', 'À bientôt');
    }

    public function testSameEmailWrittenDifferentlyIsRejected(): void
    {
        $this->submit(['email' => 'lea@exemple.fr']);
        $this->assertResponseStatusCodeSame(303);

        $this->submit(['email' => ' Lea@Exemple.FR ']);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('body', 'Cette adresse est déjà inscrite.');
        $this->assertSame(1, $this->manager->getRepository(Registration::class)->count([]));
    }

    public function testStudentCardIsNotSavedForARegularTicket(): void
    {
        $this->submit(['ticket' => 'regular', 'studentCard' => 'ABCD1234']);

        $this->assertResponseStatusCodeSame(303);
        $this->assertNull($this->onlyRegistration()->getStudentCard());
    }

    public function testStudentCardIsSavedForAStudentTicket(): void
    {
        $this->submit(['ticket' => 'student', 'studentCard' => 'ABCD1234']);

        $this->assertResponseStatusCodeSame(303);
        $this->assertSame('ABCD1234', $this->onlyRegistration()->getStudentCard());
    }

    public function testFullEventIsRejected(): void
    {
        $this->takeSeats(50);

        $this->submit(['companions' => '0']);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('body', 'L\'événement est complet.');
        $this->assertSame(1, $this->manager->getRepository(Registration::class)->count([]));
    }

    public function testTooManyCompanionsIsRejected(): void
    {
        $this->takeSeats(49);

        $this->submit(['companions' => '1']);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('body', 'Il ne reste que 1 place(s).');
        $this->assertSame(1, $this->manager->getRepository(Registration::class)->count([]));
    }

    public function testLastSeatCanBeTaken(): void
    {
        $this->takeSeats(49);

        $this->submit(['companions' => '0']);

        $this->assertResponseStatusCodeSame(303);
    }

    public function testClosedEventShowsNoForm(): void
    {
        static::mockTime('2030-06-14');

        $this->client->request('GET', '/inscription');

        $this->assertResponseStatusCodeSame(200);
        $this->assertSelectorTextContains('body', 'Les inscriptions sont closes.');
        $this->assertSelectorNotExists('form');
    }

    public function testSubmissionAfterClosingIsRefused(): void
    {
        $crawler = $this->client->request('GET', '/inscription');
        $form = $crawler->selectButton('M\'inscrire')->form($this->valid());
        static::mockTime('2030-06-14');

        $this->client->submit($form);

        $this->assertResponseStatusCodeSame(403);
        $this->assertSelectorTextContains('body', 'Les inscriptions sont closes.');
        $this->assertSame(0, $this->manager->getRepository(Registration::class)->count([]));
    }

    public function testUnknownReferenceIsNotFound(): void
    {
        foreach (['/inscription/7f9c3a1e-5b2d-4c8e-9a41-0d6e2b8f1c35', '/inscription/abc', '/inscription/1'] as $url) {
            $this->client->request('GET', $url);
            $this->assertResponseStatusCodeSame(404, $url);
        }
    }

    public function testHtmlIsEscaped(): void
    {
        $this->submit(['fullName' => '<script>alert(1)</script>']);
        $this->client->followRedirect();

        $this->assertResponseIsSuccessful();
        $this->assertStringNotContainsString('<script>', (string) $this->client->getResponse()->getContent());
        $this->assertSelectorTextContains('body', '<script>alert(1)</script>');
    }

    /**
     * @return array<string, string>
     */
    private function valid(): array
    {
        return [
            'registration[fullName]' => 'Léa Martin',
            'registration[email]' => 'lea@exemple.fr',
            'registration[phone]' => '06 12 34 56 78',
            'registration[ticket]' => 'regular',
            'registration[studentCard]' => '',
            'registration[companions]' => '0',
            'registration[comment]' => '',
            'registration[acceptTerms]' => '1',
        ];
    }

    /**
     * @param array<string, string> $values
     *
     * @return array<string, string>
     */
    private function prefixed(array $values): array
    {
        $fields = $this->valid();
        foreach ($values as $name => $value) {
            $fields['registration['.$name.']'] = $value;
        }

        return $fields;
    }

    /**
     * @param array<string, string> $values
     */
    private function submit(array $values): void
    {
        $this->client->request('GET', '/inscription');
        $fields = $this->prefixed($values);
        if ('' === $fields['registration[acceptTerms]']) {
            unset($fields['registration[acceptTerms]']);
        }
        $this->client->submitForm('M\'inscrire', $fields);
    }

    /**
     * Valeurs lues dans le formulaire puis modifiées : ce qu'un navigateur
     * simulé refuserait d'envoyer (valeur hors liste, champ en trop).
     *
     * @param array<string, string> $values
     */
    private function submitRaw(array $values): void
    {
        $crawler = $this->client->request('GET', '/inscription');
        $sent = $crawler->selectButton('M\'inscrire')->form()->getPhpValues();
        $sent['registration'] = array_merge($sent['registration'], $this->unprefixedValid(), $values);
        if ('' === ($sent['registration']['acceptTerms'] ?? null)) {
            unset($sent['registration']['acceptTerms']);
        }

        $this->client->request('POST', '/inscription', $sent);
    }

    /**
     * @return array<string, string>
     */
    private function unprefixedValid(): array
    {
        $values = [];
        foreach ($this->valid() as $name => $value) {
            $values[substr($name, 13, -1)] = $value;
        }

        return $values;
    }

    private function onlyRegistration(): Registration
    {
        $this->manager->clear();
        $registrations = static::getContainer()->get(RegistrationRepository::class)->findAll();
        $this->assertCount(1, $registrations);

        return $registrations[0];
    }

    private function takeSeats(int $seats, string $email = 'plein@exemple.fr'): void
    {
        $data = new RegistrationData();
        $data->fullName = 'Groupe';
        $data->email = $email;
        $data->ticket = TicketType::Regular;
        $data->companions = $seats - 1;

        $this->manager->persist(Registration::fromData($data, new \DateTimeImmutable('2030-05-01')));
        $this->manager->flush();
    }
}

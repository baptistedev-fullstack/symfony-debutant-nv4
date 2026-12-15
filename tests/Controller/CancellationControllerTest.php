<?php

namespace App\Tests\Controller;

use App\Entity\Registration;
use App\Registration\RegistrationData;
use App\Registration\TicketType;
use App\Tests\ResetDatabaseTrait;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;

final class CancellationControllerTest extends WebTestCase
{
    use ClockSensitiveTrait;
    use ResetDatabaseTrait;

    private const BUTTON = 'Annuler mon inscription';
    private const NO_MATCH = 'Aucune inscription ne correspond à ces informations.';
    private const UNKNOWN_REFERENCE = '7f9c3a1e-5b2d-4c8e-9a41-0d6e2b8f1c35';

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
     * @return iterable<string, array{string, string}>
     */
    public static function mismatches(): iterable
    {
        yield 'bonne référence, autre email' => ['@reference', 'autre@exemple.fr'];
        yield 'bon email, autre référence' => [self::UNKNOWN_REFERENCE, 'lea@exemple.fr'];
        yield 'les deux inconnus' => [self::UNKNOWN_REFERENCE, 'autre@exemple.fr'];
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function tamperedSubmissions(): iterable
    {
        $unsafe = 'Ce champ contient des caractères non autorisés.';
        yield 'référence vide' => [['reference' => ''], 'Indiquez votre référence.'];
        yield 'référence d\'espaces' => [['reference' => '   '], 'Indiquez votre référence.'];
        yield 'email vide' => [['email' => ''], 'Indiquez votre adresse email.'];
        yield 'email mal formé' => [['email' => 'pas-un-email'], 'Cette adresse email n\'est pas valide.'];
        yield 'email trop long' => [['email' => str_repeat('a', 200).'@exemple.fr'], 'Cette adresse email n\'est pas valide.'];
        yield 'référence avec octet nul' => [['reference' => "7f\09c"], $unsafe];
        yield 'référence en UTF-8 invalide' => [['reference' => "7f9c\xE9"], $unsafe];
        yield 'email avec octet nul' => [['email' => "lea\0@exemple.fr"], $unsafe];
        yield 'email en UTF-8 invalide' => [['email' => "l\xE9a@exemple.fr"], $unsafe];
        yield 'référence en tableau' => [['reference' => ['a']], $unsafe];
        yield 'email en tableau' => [['email' => ['a']], $unsafe];
        yield 'champ en trop' => [['unknown' => 'x'], 'Le formulaire est invalide.'];
        yield 'jeton CSRF faux' => [['_token' => 'faux'], 'Le formulaire a expiré, réessayez.'];
    }

    public function testCancelRemovesTheRegistration(): void
    {
        $registration = $this->register();

        $this->submit($registration->getReference()->toRfc4122(), 'lea@exemple.fr');

        $this->assertResponseStatusCodeSame(303);
        $this->assertResponseRedirects('/');
        $this->client->followRedirect();
        $this->assertSelectorTextContains('[role="status"]', 'Votre inscription est annulée.');
        $this->assertSame(0, $this->manager->getRepository(Registration::class)->count([]));
    }

    public function testEmailIsMatchedWhateverItsWriting(): void
    {
        $registration = $this->register();

        $this->submit(strtoupper($registration->getReference()->toRfc4122()), ' Lea@Exemple.FR ');

        $this->assertResponseStatusCodeSame(303);
        $this->assertSame(0, $this->manager->getRepository(Registration::class)->count([]));
    }

    public function testSeatIsAvailableAgainAfterCancelling(): void
    {
        $registration = $this->register(50);
        $this->client->request('GET', '/');
        $this->assertSelectorTextContains('body', 'complet');

        $this->submit($registration->getReference()->toRfc4122(), 'lea@exemple.fr');
        $this->client->request('GET', '/');

        $this->assertSelectorTextContains('body', '50 places restantes');
    }

    public function testCancellingRemainsPossibleAfterClosing(): void
    {
        $registration = $this->register();
        static::mockTime('2030-06-14');

        $this->submit($registration->getReference()->toRfc4122(), 'lea@exemple.fr');

        $this->assertResponseStatusCodeSame(303);
        $this->assertSame(0, $this->manager->getRepository(Registration::class)->count([]));
    }

    #[DataProvider('mismatches')]
    public function testMismatchKeepsTheRegistration(string $reference, string $email): void
    {
        $registration = $this->register();
        if ('@reference' === $reference) {
            $reference = $registration->getReference()->toRfc4122();
        }

        $this->submit($reference, $email);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('body', self::NO_MATCH);
        $this->assertSelectorCount(1, '[role="alert"]');
        $this->assertSame(1, substr_count((string) $this->client->getResponse()->getContent(), self::NO_MATCH));
        $this->assertSame(1, substr_count((string) $this->client->getResponse()->getContent(), 'id="cancellation_data_error1"'));
        $this->assertSame(1, $this->manager->getRepository(Registration::class)->count([]));
    }

    public function testMalformedReferenceIsRejected(): void
    {
        $this->register();

        $this->submit('abc', 'lea@exemple.fr');

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('body', 'Cette référence n\'est pas valide.');
        $this->assertSelectorTextNotContains('body', self::NO_MATCH);
        $this->assertSame(1, $this->manager->getRepository(Registration::class)->count([]));
    }

    public function testEachFieldShowsOneMessage(): void
    {
        $crawler = $this->client->request('GET', '/annulation');
        $this->client->submit($crawler->selectButton(self::BUTTON)->form([
            'cancellation_data[reference]' => '',
            'cancellation_data[email]' => '',
        ]));

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorCount(2, 'form li');
        $this->assertSelectorTextContains('body', 'Indiquez votre référence.');
        $this->assertSelectorTextContains('body', 'Indiquez votre adresse email.');
    }

    /**
     * @param array<string, mixed> $values
     */
    #[DataProvider('tamperedSubmissions')]
    public function testTamperedSubmissionIsRefusedInFrench(array $values, string $message): void
    {
        $registration = $this->register();
        $crawler = $this->client->request('GET', '/annulation');
        $sent = $crawler->selectButton(self::BUTTON)->form()->getPhpValues();
        $sent['cancellation_data'] = array_merge($sent['cancellation_data'], [
            'reference' => $registration->getReference()->toRfc4122(),
            'email' => 'lea@exemple.fr',
        ], $values);

        $this->client->request('POST', '/annulation', $sent);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('body', $message);
        $this->assertSelectorTextNotContains('body', 'This ');
        $this->assertSame(1, $this->manager->getRepository(Registration::class)->count([]));
    }

    public function testOversizedPostIsRefusedInFrench(): void
    {
        $this->register();
        $crawler = $this->client->request('GET', '/annulation');
        $sent = $crawler->selectButton(self::BUTTON)->form()->getPhpValues();

        $this->client->request('POST', '/annulation', $sent, [], ['CONTENT_LENGTH' => 999999999]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('body', 'Le formulaire envoyé est trop volumineux.');
        $this->assertSame(1, $this->manager->getRepository(Registration::class)->count([]));
    }

    public function testGetNeverDeletes(): void
    {
        $registration = $this->register();
        $reference = $registration->getReference()->toRfc4122();

        $this->client->request('GET', '/annulation?reference='.$reference.'&email=lea@exemple.fr&cancellation_data[email]=lea@exemple.fr');

        $this->assertResponseIsSuccessful();
        $this->assertSame(1, $this->manager->getRepository(Registration::class)->count([]));
    }

    public function testOtherMethodsAreNotAllowed(): void
    {
        $this->client->request('DELETE', '/annulation');

        $this->assertResponseStatusCodeSame(405);
    }

    public function testReferenceIsPrefilledFromTheConfirmationPage(): void
    {
        $registration = $this->register();
        $reference = $registration->getReference()->toRfc4122();

        $this->client->request('GET', '/inscription/'.$reference);
        $this->client->clickLink(self::BUTTON);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('input[name="cancellation_data[reference]"][value="'.$reference.'"]');
        $this->assertSelectorExists('input[name="cancellation_data[email]"]:not([value])');
    }

    public function testJunkReferenceInTheUrlIsDisplayedEscaped(): void
    {
        $this->client->request('GET', '/annulation', ['reference' => '"><script>alert(1)</script>']);

        $this->assertResponseIsSuccessful();
        $this->assertStringNotContainsString('<script>', (string) $this->client->getResponse()->getContent());
        $this->assertSelectorExists('input[name="cancellation_data[reference]"][value*="alert(1)"]');
    }

    /**
     * @param array<string, mixed> $query
     */
    #[DataProvider('unusableQueries')]
    public function testUnusableReferenceInTheUrlIsIgnored(array $query): void
    {
        $this->client->request('GET', '/annulation', $query);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('input[name="cancellation_data[reference]"]:not([value])');
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function unusableQueries(): iterable
    {
        yield 'tableau' => [['reference' => ['a', 'b']]];
        yield 'UTF-8 invalide' => [['reference' => "ab\xE9"]];
        yield 'octet nul' => [['reference' => "ab\0c"]];
    }

    public function testFormPageHasTheSubmitButton(): void
    {
        $this->client->request('GET', '/annulation');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Annuler mon inscription');
        $this->assertSelectorExists('form[method="post"] button[type="submit"]');
    }

    public function testHomeLinksToCancellation(): void
    {
        $this->client->request('GET', '/');

        $this->assertSelectorExists('a[href="/annulation"]');
    }

    private function submit(string $reference, string $email): void
    {
        $this->client->request('GET', '/annulation');
        $this->client->submitForm(self::BUTTON, [
            'cancellation_data[reference]' => $reference,
            'cancellation_data[email]' => $email,
        ]);
    }

    private function register(int $seats = 1): Registration
    {
        $data = new RegistrationData();
        $data->fullName = 'Léa Martin';
        $data->email = 'lea@exemple.fr';
        $data->ticket = TicketType::Regular;
        $data->companions = $seats - 1;

        $registration = Registration::fromData($data, new \DateTimeImmutable('2030-05-01'));
        $this->manager->persist($registration);
        $this->manager->flush();
        $this->manager->clear();

        return $registration;
    }
}

<?php

namespace App\Tests\Form;

use App\Tests\ResetDatabaseTrait;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\DomCrawler\Crawler;

final class ThemeTest extends WebTestCase
{
    use ClockSensitiveTrait;
    use ResetDatabaseTrait;

    protected function setUp(): void
    {
        static::mockTime('2030-06-01');
    }

    public function testErrorsAreLinkedToTheirField(): void
    {
        $crawler = $this->submitRegistration(['registration[fullName]' => '']);

        $input = $crawler->filter('input[name="registration[fullName]"]');
        $this->assertSame('true', $input->attr('aria-invalid'));
        $error = $this->describedBy($crawler, $input);
        $this->assertStringContainsString('Indiquez votre nom.', $error->text());
        // L'erreur est dite par un texte, pas seulement par la couleur.
        $this->assertStringContainsString('Erreur :', $error->text());
    }

    public function testHelpAndErrorAreBothAnnounced(): void
    {
        $crawler = $this->submitRegistration([
            'registration[ticket]' => 'student',
            'registration[studentCard]' => 'abc',
        ]);

        $input = $crawler->filter('input[name="registration[studentCard]"]');
        $ids = explode(' ', (string) $input->attr('aria-describedby'));
        $this->assertCount(2, $ids);
        $texts = array_map(static fn (string $id): string => $crawler->filter('#'.$id)->text(), $ids);
        $this->assertStringContainsString('Uniquement pour le tarif étudiant :', implode('|', $texts));
        $this->assertStringContainsString('Le numéro contient 8 à 12 lettres majuscules ou chiffres.', implode('|', $texts));
    }

    public function testThemeAppliesToTheCancellationFormToo(): void
    {
        $client = static::createClient();
        $this->resetDatabase();
        $crawler = $client->request('GET', '/annulation');
        $crawler = $client->submit($crawler->selectButton('Annuler mon inscription')->form(['cancellation_data[email]' => 'pas-un-email']));

        $input = $crawler->filter('input[name="cancellation_data[email]"]');
        $this->assertSame('true', $input->attr('aria-invalid'));
        $this->assertStringContainsString('Cette adresse email n\'est pas valide.', $this->describedBy($crawler, $input)->text());
        $this->assertSelectorExists('.field');
    }

    public function testFormPagesLoadTheSingleSubmitScript(): void
    {
        $client = static::createClient();
        $this->resetDatabase();

        foreach (['/inscription', '/annulation'] as $url) {
            $script = $client->request('GET', $url)->filter('script[src="/js/single-submit.js"]');
            $this->assertCount(1, $script, $url);
            $this->assertNotNull($script->attr('defer'), $url);
        }
        $this->assertFileExists(static::getContainer()->getParameter('kernel.project_dir').'/public/js/single-submit.js');
    }

    public function testValidFieldIsNotMarkedInvalid(): void
    {
        $crawler = $this->submitRegistration(['registration[fullName]' => '']);

        $this->assertNull($crawler->filter('input[name="registration[email]"]')->attr('aria-invalid'));
        $this->assertNull($crawler->filter('input[name="registration[email]"]')->attr('aria-describedby'));
    }

    /**
     * @param array<string, string> $values
     */
    private function submitRegistration(array $values): Crawler
    {
        $client = static::createClient();
        $this->resetDatabase();
        $crawler = $client->request('GET', '/inscription');

        return $client->submit($crawler->selectButton('M\'inscrire')->form($values + [
            'registration[fullName]' => 'Léa Martin',
            'registration[email]' => 'lea@exemple.fr',
            'registration[acceptTerms]' => '1',
        ]));
    }

    private function describedBy(Crawler $crawler, Crawler $input): Crawler
    {
        $id = (string) $input->attr('aria-describedby');
        $this->assertNotSame('', $id);

        return $crawler->filter('#'.$id);
    }
}

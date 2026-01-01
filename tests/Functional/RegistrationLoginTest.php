<?php

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class RegistrationLoginTest extends WebTestCase
{
    public function testRegisterAndLoginFlow()
    {
        $client = static::createClient();

        // ensure no existing test user
        $container = static::getContainer();
        $em = $container->get(EntityManagerInterface::class);
        $existing = $em->getRepository(User::class)->findOneBy(['email' => 'newuser@example.test']);
        if ($existing) {
            $em->remove($existing);
            $em->flush();
        }

        // GET register page
        $crawler = $client->request('GET', '/register');
        $this->assertResponseStatusCodeSame(200);
        $this->assertStringContainsString('Register', $client->getResponse()->getContent());

        // submit registration (use form selector if present)
        $form = null;
        if ($crawler->filter('form')->count()) {
            $form = $crawler->selectButton('Register')->form();
        } else {
            // fallback: submit POST directly
            $form = $client->request('POST', '/register', [
                'registration' => [
                    'email' => 'newuser@example.test',
                    'firstName' => 'New',
                    'lastName' => 'User',
                    'plainPassword' => ['first' => 'password123', 'second' => 'password123'],
                ],
            ]);
        }
        $form['registration[email]'] = 'newuser@example.test';
        $form['registration[firstName]'] = 'New';
        $form['registration[lastName]'] = 'User';
        $form['registration[plainPassword][first]'] = 'password123';
        $form['registration[plainPassword][second]'] = 'password123';

        $client->submit($form);
        $this->assertResponseRedirects('/login');

        // follow redirect to login
        $client->followRedirect();
        $this->assertSelectorExists('form');

        // login with our new user
        $form = $client->getCrawler()->selectButton('Login')->form();
        $form['email'] = 'newuser@example.test';
        $form['password'] = 'password123';

        $client->submit($form);
        $this->assertResponseRedirects('/home');

        // follow redirect to home
        $client->followRedirect();
        $this->assertSelectorExists('.navbar');

        // cleanup: remove user
        $container = static::getContainer();
        $em = $container->get(EntityManagerInterface::class);
        $user = $em->getRepository(User::class)->findOneBy(['email' => 'newuser@example.test']);
        if ($user) {
            $em->remove($user);
            $em->flush();
        }
    }
}

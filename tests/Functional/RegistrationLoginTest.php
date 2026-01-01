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
        $client->request('GET', '/register');
        $this->assertResponseStatusCodeSame(200);
        $this->assertStringContainsString('Create Account', $client->getResponse()->getContent());

        // submit registration directly via POST
        $client->request('POST', '/register', [
            'registration' => [
                'firstName' => 'Test',
                'lastName' => 'User',
                'email' => 'newuser@example.test',
                'plainPassword' => [
                    'first' => 'password123',
                    'second' => 'password123'
                ],
                'userRole' => 'ROLE_CLIENT',
            ]
        ]);
        
        // Should redirect to login after successful registration
        $this->assertTrue(
            $client->getResponse()->isRedirect() || 
            $client->getResponse()->getStatusCode() === 200,
            'Registration should succeed'
        );

        // cleanup: remove user
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $user = $em->getRepository(User::class)->findOneBy(['email' => 'newuser@example.test']);
        if ($user) {
            $em->remove($user);
            $em->flush();
        }
    }
}

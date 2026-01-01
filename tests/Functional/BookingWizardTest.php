<?php

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class BookingWizardTest extends WebTestCase
{
    public function testSelectPageLoads(): void
    {
        $client = static::createClient();
        $client->request('GET', '/book/select');

        $this->assertResponseStatusCodeSame(200);
    }

    public function testConfirmPageRequiresLogin(): void
    {
        $client = static::createClient();

        // Try to access confirm without session/login
        $client->request('GET', '/book/confirm');

        // Should redirect to select since no booking data
        $this->assertResponseRedirects('/book/select');
    }

    public function testInvalidEventInSessionRedirectsToSelect(): void
    {
        $client = static::createClient();

        // Make a request first to initialize session
        $client->request('GET', '/book/select');

        // Now set invalid event_id in session
        $session = $client->getRequest()->getSession();
        $session->set('booking', [
            'event_id' => 999999,
            'tickets' => 2,
        ]);
        $session->save();

        $client->request('GET', '/book/confirm');

        $this->assertResponseRedirects('/book/select');
    }
}


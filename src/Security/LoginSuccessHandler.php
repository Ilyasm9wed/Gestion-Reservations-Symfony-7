<?php

namespace App\Security;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationSuccessHandlerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class LoginSuccessHandler implements AuthenticationSuccessHandlerInterface
{
    private ?\Symfony\Component\HttpFoundation\Session\SessionInterface $session = null;

    public function __construct(private UrlGeneratorInterface $urlGenerator, private RequestStack $requestStack)
    {
        $this->session = $this->requestStack->getSession();
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token): Response
    {
        // If we saved a booking return URL, use it
        $return = $this->session?->get('booking_return');
        if ($return) {
            $this->session?->remove('booking_return');
            return new RedirectResponse($return);
        }

        // default home
        return new RedirectResponse($this->urlGenerator->generate('app_home'));
    }
}

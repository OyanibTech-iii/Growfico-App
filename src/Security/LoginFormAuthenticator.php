<?php

namespace App\Security;

use App\Entity\User;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractLoginFormAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\CsrfTokenBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\RememberMeBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\SecurityRequestAttributes;
use Symfony\Component\Security\Http\Util\TargetPathTrait;

class LoginFormAuthenticator extends AbstractLoginFormAuthenticator
{
    use TargetPathTrait;

    public const LOGIN_ROUTE = 'app_login';

    public function __construct(private UrlGeneratorInterface $urlGenerator)
    {
    }

    public function authenticate(Request $request): Passport
    {
        $email = $request->request->get('email', '');

        $request->getSession()->set(SecurityRequestAttributes::LAST_USERNAME, $email);

        return new Passport(
            new UserBadge($email),
            new PasswordCredentials($request->request->get('password', '')),
            [
                new CsrfTokenBadge('authenticate', $request->request->get('_csrf_token')),
                new RememberMeBadge(),
            ]
        );
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        // Check if there's a target path (user was redirected to login from a protected page)
        if ($targetPath = $this->getTargetPath($request->getSession(), $firewallName)) {
            return new RedirectResponse($targetPath);
        }

        /** @var User $user */
        $user = $token->getUser();

        // Debug: Log user information (remove this in production)
        error_log('Login successful for user: ' . $user->getEmail() . ' with roles: ' . implode(', ', $user->getRoles()));

        // Role-based redirect logic following Symfony 7.3 best practices
        if ($this->hasRole($user, 'ROLE_ADMIN')) {
            $url = $this->urlGenerator->generate('app_admin_dashboard');
            error_log('Redirecting admin user to: ' . $url);
            return new RedirectResponse($url);
        }

        if ($this->hasRole($user, 'ROLE_MODERATOR')) {
            $url = $this->urlGenerator->generate('app_user_page');
            error_log('Redirecting moderator user to: ' . $url);
            return new RedirectResponse($url);
        }

        // Default redirect for regular users
        $url = $this->urlGenerator->generate('app_user_page');
        error_log('Redirecting regular user to: ' . $url);
        return new RedirectResponse($url);
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        // Store the last username for the login form
        $request->getSession()->set(SecurityRequestAttributes::LAST_USERNAME, $request->request->get('email', ''));
        
        // Let the parent handle the failure (redirect to login page)
        return parent::onAuthenticationFailure($request, $exception);
    }

    protected function getLoginUrl(Request $request): string
    {
        return $this->urlGenerator->generate(self::LOGIN_ROUTE);
    }

    /**
     * Check if user has a specific role (case-insensitive)
     */
    private function hasRole(User $user, string $role): bool
    {
        $userRoles = array_map('strtoupper', $user->getRoles());
        return in_array(strtoupper($role), $userRoles, true);
    }
}

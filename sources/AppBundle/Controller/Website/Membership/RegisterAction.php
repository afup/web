<?php

declare(strict_types=1);

namespace AppBundle\Controller\Website\Membership;

use AppBundle\Association\Factory\UserFactory;
use AppBundle\Association\Form\RegisterUserType;
use AppBundle\Association\Model\Repository\UserRepository;
use AppBundle\Association\UserMembership\UserService;
use AppBundle\AuditLog\Audit;
use AppBundle\Twig\ViewRenderer;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Security\Http\Authentication\UserAuthenticatorInterface;
use Symfony\Component\Security\Http\Authenticator\FormLoginAuthenticator;

final class RegisterAction extends AbstractController
{
    public function __construct(
        private readonly ViewRenderer $view,
        private readonly UserFactory $userFactory,
        private readonly UserRepository $userRepository,
        private readonly UserService $userService,
        private readonly UserAuthenticatorInterface $userAuthenticator,
        #[Autowire('@security.authenticator.form_login.legacy_secured_area')]
        private readonly FormLoginAuthenticator $formLoginAuthenticator,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly Audit $audit,
        #[Target('register_ip')]
        private readonly RateLimiterFactoryInterface $registerIpLimiter,
    ) {}

    public function __invoke(Request $request): Response
    {
        $user = $this->userFactory->createForRegister();

        $form = $this->createForm(RegisterUserType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid() && $this->isRegistrationAllowed($request, $form)) {
            $hash = $this->passwordHasher->hashPassword($user, $user->getPassword());
            $user->setPassword($hash);
            $this->userRepository->save($user);

            $this->audit->log('Ajout de la personne physique ' . $user->getFirstName() . ' ' . $user->getLastName());

            $this->userService->sendWelcomeEmail($user);
            $this->addFlash('notice', 'Merci pour votre inscription. Il ne reste plus qu\'à régler votre cotisation.');

            return $this->userAuthenticator->authenticateUser($user, $this->formLoginAuthenticator, $request);
        }

        return $this->view->render('admin/association/membership/register.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    /**
     * Seules les soumissions valides sont comptées : corriger une erreur de
     * saisie ne consomme pas le quota.
     *
     * @param FormInterface<mixed> $form
     */
    private function isRegistrationAllowed(Request $request, FormInterface $form): bool
    {
        $limit = $this->registerIpLimiter->create($request->getClientIp())->consume(1);

        if ($limit->isAccepted()) {
            return true;
        }

        $form->addError(new FormError('Trop de tentatives d\'inscription, merci de réessayer plus tard.'));

        return false;
    }
}

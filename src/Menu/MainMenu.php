<?php

namespace App\Menu;

use App\Security\Voter\BoardVoter;
use App\Security\Voter\ProductVoter;
use Spatie\Menu\Link;
use Spatie\Menu\Menu;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Http\Logout\LogoutUrlGenerator;
use Symfony\UX\Icons\IconRendererInterface;

final readonly class MainMenu
{
    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
        private RequestStack $requestStack,
        private AuthorizationCheckerInterface $authorizationChecker,
        #[Autowire(service: 'security.logout_url_generator')]
        private LogoutUrlGenerator $logoutUrlGenerator,
        private IconRendererInterface $iconRenderer,
    ) {
    }

    public function build(): Menu
    {
        return Menu::new()
            ->add($this->link('Home', 'bi:house', 'app_home'))
            ->addIf(
                $this->authorizationChecker->isGranted(BoardVoter::MANAGE),
                $this->link('Boards', 'bi:kanban', 'app_board_index', ['app_board_', 'app_task_']),
            )
            ->addIf(
                $this->authorizationChecker->isGranted(ProductVoter::MANAGE),
                $this->link('Products', 'bi:box-seam', 'app_product_index', ['app_product_']),
            )
            ->add($this->authorizationChecker->isGranted('IS_AUTHENTICATED')
                ? Link::to(htmlspecialchars($this->logoutUrlGenerator->getLogoutPath('main')), $this->label('Log out', 'bi:box-arrow-right'))
                : $this->link('Log in', 'bi:box-arrow-in-right', 'app_login'))
            ->addClass('nav navbar-nav')
            ->addItemParentClass('nav-item')
            ->addItemClass('nav-link')
            ->setActiveClassOnParent(false)
            ->setActiveClassOnLink();
    }

    private function label(string $label, string $icon): string
    {
        return $this->iconRenderer->renderIcon($icon).' '.htmlspecialchars($label);
    }

    private function link(string $label, string $icon, string $route, array $activePrefixes = []): Link
    {
        $link = Link::to($this->urlGenerator->generate($route), $this->label($label, $icon));

        $currentRoute = $this->requestStack->getCurrentRequest()?->attributes->getString('_route') ?? '';
        if (array_any($activePrefixes ?: [$route], static fn (string $prefix): bool => str_starts_with($currentRoute, $prefix))) {
            $link->setActive()->setAttribute('aria-current', 'page');
        }

        return $link;
    }
}

<?php

namespace App\Twig\Components;

use App\Menu\MainMenu;
use Spatie\Menu\Menu;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

#[AsTwigComponent]
final readonly class Navbar
{
    public function __construct(private MainMenu $mainMenu)
    {
    }

    public function getMenu(): Menu
    {
        return $this->mainMenu->build();
    }
}

<?php
declare(strict_types=1);

namespace App\Views;

use App\Core\Url;
use App\Core\View;

/** The menu area of the layout. Role-specific entries come with the login ticket. */
final class MenuView extends View
{
    public function __construct(
        private ?array $account,
        private string $csrfToken,
    ) {
    }

    public function render(): string
    {
        if ($this->account === null) {
            return $this->fill(
                '<a href="index.php">Accueil</a> <a href="{{login}}">Connexion</a>',
                ['login' => Url::to('auth', 'login')]
            );
        }
        return $this->fill(<<<'HTML'
<a href="index.php">Accueil</a>
<span class="who">{{username}}</span>
<form method="post" action="{{logout}}" class="inline">
    {{csrf}}
    <button type="submit">Déconnexion</button>
</form>
HTML, [
            'username' => $this->account['username'],
            'logout'   => Url::to('auth', 'logout'),
            'csrf'     => new CsrfFieldView($this->csrfToken),
        ]);
    }
}

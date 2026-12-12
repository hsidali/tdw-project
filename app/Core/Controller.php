<?php
declare(strict_types=1);

namespace App\Core;

/** Base class of every controller. Controllers hold no SQL and no HTML. */
abstract class Controller
{
    public function __construct(
        protected Application $app,
        protected Request $request,
    ) {
    }

    /** A full page: the given view inside the shared layout. */
    protected function page(string $title, View $content, int $status = 200): Response
    {
        return $this->app->page($this->request, $title, $content, $status);
    }

    protected function redirect(string $url): Response
    {
        return Response::redirect($url);
    }
}

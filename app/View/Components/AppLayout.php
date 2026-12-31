<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class AppLayout extends Component
{
    /**
     * @param  string|null  $title  Browser tab title for the page, e.g. "My Reports - Madinup".
     * @param  string|null  $description  One line about the page, for search engines and shared links.
     * @param  string|null  $image  Full address of the picture a shared link shows. Defaults to the logo card.
     */
    public function __construct(
        public ?string $title = null,
        public ?string $description = null,
        public ?string $image = null,
    )
    {
    }

    /**
     * Get the view / contents that represents the component.
     */
    public function render(): View
    {
        return view('layouts.app');
    }
}

<?php
declare(strict_types=1);

namespace App\Contracts;

/** Contract for every object that can render itself as an HTML table row. */
interface Printable
{
    public function render(): string;
}

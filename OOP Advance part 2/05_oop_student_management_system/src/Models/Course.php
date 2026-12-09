<?php
declare(strict_types=1);

namespace App\Models;

use App\Contracts\Printable;

class Course implements Printable
{
    public function __construct(
        private string $code,
        private string $title,
        private int $credits
    ) {}

    public function getCode(): string { return $this->code; }

    public function getTitle(): string { return $this->title; }

    public function getCredits(): int { return $this->credits; }

    public function render(): string
    {
        return sprintf(
            '<tr><td>%s</td><td>%s</td><td>%d</td></tr>',
            htmlspecialchars($this->code, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($this->title, ENT_QUOTES, 'UTF-8'),
            $this->credits
        );
    }
}

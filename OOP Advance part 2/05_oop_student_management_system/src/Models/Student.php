<?php
declare(strict_types=1);

namespace App\Models;

use App\Contracts\Printable;

class Student extends Person implements Printable
{
    public function __construct(
        private int $id,
        string $name,
        string $email,
        private string $department
    ) {
        parent::__construct($name, $email);
    }

    public function getId(): int { return $this->id; }

    public function getDepartment(): string { return $this->department; }

    public function role(): string { return 'Student'; }

    public function render(): string
    {
        return sprintf(
            '<tr><td>%d</td><td>%s</td><td>%s</td><td>%s</td></tr>',
            $this->id,
            htmlspecialchars($this->getName(), ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($this->getEmail(), ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($this->department, ENT_QUOTES, 'UTF-8')
        );
    }
}

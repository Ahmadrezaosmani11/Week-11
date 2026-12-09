<?php
// Week 6 – OOP Form Processing: validate first, create the Student object only when data is valid,
// then display it through methods (never by reading internal properties directly).
declare(strict_types=1);

function e(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }

class Student
{
    public function __construct(
        private int $id,
        private string $name,
        private string $email,
        private string $department,
        private int $year
    ) {}

    public function getId(): int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getEmail(): string { return $this->email; }
    public function getDepartment(): string { return $this->department; }
    public function getYear(): int { return $this->year; }

    public function introduce(): string
    {
        return "{$this->name} studies {$this->department} (year {$this->year}).";
    }

    public function display(): string
    {
        return "#{$this->id} – {$this->name} <{$this->email}>";
    }
}

const DEPARTMENTS = ['Computer Science', 'Software Engineering', 'Information Systems', 'Networks'];

/** Validates raw form data and returns a list of error messages (empty = valid). */
function validateStudentInput(array $in): array
{
    $errors = [];
    if (!preg_match('/^\d{4,8}$/', $in['id'])) { $errors['id'] = 'Student ID must contain 4 to 8 digits.'; }
    if (mb_strlen($in['name']) < 3 || mb_strlen($in['name']) > 60) { $errors['name'] = 'Name must contain 3 to 60 characters.'; }
    if (!filter_var($in['email'], FILTER_VALIDATE_EMAIL)) { $errors['email'] = 'Enter a valid email address.'; }
    if (!in_array($in['department'], DEPARTMENTS, true)) { $errors['department'] = 'Choose a department.'; }
    if (filter_var($in['year'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]) === false) {
        $errors['year'] = 'Year of study must be between 1 and 5.';
    }
    return $errors;
}

$old = ['id' => '', 'name' => '', 'email' => '', 'department' => '', 'year' => ''];
$errors = [];
$student = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $key => $_) {
        $value = $_POST[$key] ?? '';
        $old[$key] = is_string($value) ? trim($value) : '';
    }
    $errors = validateStudentInput($old);

    if ($errors === []) {                       // object is created ONLY after successful validation
        $student = new Student((int) $old['id'], $old['name'], $old['email'], $old['department'], (int) $old['year']);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>OOP Form Processing</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<main class="card">
    <p class="back"><a href="../index.php">← All labs</a></p>
    <h1>OOP Form Processing – Student Registration</h1>
    <p class="muted">Flow: read input → validate → <code>new Student(...)</code> only if valid → display with getters and methods.</p>

    <?php if ($errors !== []): ?><div class="error">Please correct <?= count($errors) ?> field(s). No Student object was created.</div><?php endif; ?>

    <?php if ($student !== null): ?>
        <div class="success">Student object created successfully.</div>
        <table>
            <tr><th>ID</th><td><?= $student->getId() ?></td></tr>
            <tr><th>Name</th><td><?= e($student->getName()) ?></td></tr>
            <tr><th>Email</th><td><?= e($student->getEmail()) ?></td></tr>
            <tr><th>Department</th><td><?= e($student->getDepartment()) ?></td></tr>
            <tr><th>Year</th><td><?= $student->getYear() ?></td></tr>
            <tr><th><code>introduce()</code></th><td><?= e($student->introduce()) ?></td></tr>
            <tr><th><code>display()</code></th><td><?= e($student->display()) ?></td></tr>
        </table>
        <a class="btn" href="">Register another student</a>
    <?php else: ?>
        <form method="post" action="" novalidate>
            <div class="row">
                <div>
                    <label for="id">Student ID</label>
                    <input type="text" id="id" name="id" value="<?= e($old['id']) ?>">
                    <?php if (isset($errors['id'])): ?><div class="field-error"><?= e($errors['id']) ?></div><?php endif; ?>
                </div>
                <div>
                    <label for="name">Full name</label>
                    <input type="text" id="name" name="name" value="<?= e($old['name']) ?>">
                    <?php if (isset($errors['name'])): ?><div class="field-error"><?= e($errors['name']) ?></div><?php endif; ?>
                </div>
            </div>
            <label for="email">Email</label>
            <input type="text" id="email" name="email" value="<?= e($old['email']) ?>">
            <?php if (isset($errors['email'])): ?><div class="field-error"><?= e($errors['email']) ?></div><?php endif; ?>
            <div class="row">
                <div>
                    <label for="department">Department</label>
                    <select id="department" name="department">
                        <option value="">-- choose --</option>
                        <?php foreach (DEPARTMENTS as $d): ?>
                            <option value="<?= e($d) ?>" <?= $old['department'] === $d ? 'selected' : '' ?>><?= e($d) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['department'])): ?><div class="field-error"><?= e($errors['department']) ?></div><?php endif; ?>
                </div>
                <div>
                    <label for="year">Year of study (1–5)</label>
                    <input type="text" id="year" name="year" value="<?= e($old['year']) ?>">
                    <?php if (isset($errors['year'])): ?><div class="field-error"><?= e($errors['year']) ?></div><?php endif; ?>
                </div>
            </div>
            <button type="submit">Register</button>
        </form>
    <?php endif; ?>
</main>
</body>
</html>

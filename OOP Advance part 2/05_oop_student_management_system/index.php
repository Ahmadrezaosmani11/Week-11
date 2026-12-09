<?php
// Week 6 – Mini Project: OOP Student Management System
// Classes: Person (abstract) -> Student, Course, Enrollment, Validator, Printable interface.
declare(strict_types=1);

require __DIR__ . '/src/autoload.php';

use App\Contracts\Printable;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use App\Support\Validator;

function e(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }

/** Reads one submitted row safely: every wanted key becomes a trimmed string. */
function cleanRow(mixed $source, array $keys): array
{
    $row = [];
    foreach ($keys as $key) {
        $value = is_array($source) ? ($source[$key] ?? '') : '';
        $row[$key] = is_string($value) ? trim($value) : '';
    }
    return $row;
}

/** Builds an HTML table from any list of Printable objects (polymorphism through the interface). */
function renderTable(array $headers, array $items): string
{
    $html = '<table><tr>';
    foreach ($headers as $h) { $html .= '<th>' . e($h) . '</th>'; }
    $html .= '</tr>';
    foreach ($items as $item) {
        if ($item instanceof Printable) { $html .= $item->render(); }
    }
    return $html . '</table>';
}

const ROWS_STUDENTS = 3;
const ROWS_COURSES = 3;

$validator = new Validator();
$sFields = ['id', 'name', 'email', 'department'];
$cFields = ['code', 'title', 'credits'];

$oldStudents = $oldCourses = $oldEnroll = [];
$errors = [];
$students = $courses = $enrollments = [];   // objects stored in arrays during this request only
$submitted = $_SERVER['REQUEST_METHOD'] === 'POST';

for ($i = 0; $i < ROWS_STUDENTS; $i++) { $oldStudents[$i] = cleanRow($submitted ? ($_POST['students'][$i] ?? null) : null, $sFields); }
for ($j = 0; $j < ROWS_COURSES; $j++)  { $oldCourses[$j]  = cleanRow($submitted ? ($_POST['courses'][$j] ?? null) : null, $cFields); }

if ($submitted) {
    // 1) Students – validate BEFORE creating objects
    foreach ($oldStudents as $i => $row) {
        if ($validator->isBlank($row)) { continue; }
        $rowErrors = $validator->validateStudent($row);
        foreach ($students as $existing) {
            if ($existing->getId() === (int) $row['id']) { $rowErrors[] = 'duplicate student ID'; }
        }
        if ($rowErrors !== []) {
            $errors[] = 'Student row ' . ($i + 1) . ': ' . implode('; ', $rowErrors) . '.';
            continue;
        }
        $students[$i] = new Student((int) $row['id'], $row['name'], $row['email'], $row['department']);
    }

    // 2) Courses
    foreach ($oldCourses as $j => $row) {
        if ($validator->isBlank($row)) { continue; }
        $row['code'] = strtoupper($row['code']);
        $rowErrors = $validator->validateCourse($row);
        foreach ($courses as $existing) {
            if ($existing->getCode() === $row['code']) { $rowErrors[] = 'duplicate course code'; }
        }
        if ($rowErrors !== []) {
            $errors[] = 'Course row ' . ($j + 1) . ': ' . implode('; ', $rowErrors) . '.';
            continue;
        }
        $courses[$j] = new Course($row['code'], $row['title'], (int) $row['credits']);
    }

    // 3) Enrollments connect valid students with valid courses
    $enrollInput = is_array($_POST['enroll'] ?? null) ? $_POST['enroll'] : [];
    foreach ($enrollInput as $i => $picked) {
        if (!is_array($picked)) { continue; }
        foreach ($picked as $j) {
            $iInt = filter_var($i, FILTER_VALIDATE_INT);
            $jInt = filter_var($j, FILTER_VALIDATE_INT);
            if ($iInt === false || $jInt === false || $iInt < 0 || $iInt >= ROWS_STUDENTS || $jInt < 0 || $jInt >= ROWS_COURSES) { continue; }
            $oldEnroll[$iInt][$jInt] = true;                       // remember checkbox for sticky form
            if (isset($students[$iInt], $courses[$jInt])) {
                $enrollments[] = new Enrollment($students[$iInt], $courses[$jInt]);
            } else {
                $errors[] = 'Enrollment of student row ' . ($iInt + 1) . ' in course row ' . ($jInt + 1) . ' ignored (one of them is blank or invalid).';
            }
        }
    }
}

// Total credits per student (computed from the Enrollment objects)
$credits = [];
foreach ($enrollments as $en) {
    $id = $en->getStudent()->getId();
    $credits[$id] = ($credits[$id] ?? 0) + $en->getCourse()->getCredits();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>OOP Student Management System</title>
    <link rel="stylesheet" href="../../assets/style.css">
</head>
<body>
<main class="card">
    <p class="back"><a href="../../index.php">← All labs</a></p>
    <h1>OOP Student Management System</h1>
    <p class="muted">Enter up to <?= ROWS_STUDENTS ?> students and <?= ROWS_COURSES ?> courses (blank rows are ignored). Objects are created only after validation and kept in arrays during the request.</p>

    <?php if ($errors !== []): ?>
        <div class="error"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="post" action="" novalidate>
        <h2>Students</h2>
        <?php for ($i = 0; $i < ROWS_STUDENTS; $i++): $r = $oldStudents[$i]; ?>
            <div class="row">
                <div><label>ID <?= $i + 1 ?></label><input type="text" name="students[<?= $i ?>][id]" value="<?= e($r['id']) ?>" placeholder="1001"></div>
                <div><label>Name</label><input type="text" name="students[<?= $i ?>][name]" value="<?= e($r['name']) ?>"></div>
                <div><label>Email</label><input type="text" name="students[<?= $i ?>][email]" value="<?= e($r['email']) ?>"></div>
                <div>
                    <label>Department</label>
                    <select name="students[<?= $i ?>][department]">
                        <option value="">--</option>
                        <?php foreach (Validator::DEPARTMENTS as $d): ?>
                            <option value="<?= e($d) ?>" <?= $r['department'] === $d ? 'selected' : '' ?>><?= e($d) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        <?php endfor; ?>

        <h2>Courses</h2>
        <?php for ($j = 0; $j < ROWS_COURSES; $j++): $r = $oldCourses[$j]; ?>
            <div class="row">
                <div><label>Code <?= $j + 1 ?></label><input type="text" name="courses[<?= $j ?>][code]" value="<?= e($r['code']) ?>" placeholder="CS-524"></div>
                <div><label>Title</label><input type="text" name="courses[<?= $j ?>][title]" value="<?= e($r['title']) ?>"></div>
                <div><label>Credits</label><input type="text" name="courses[<?= $j ?>][credits]" value="<?= e($r['credits']) ?>" placeholder="3"></div>
            </div>
        <?php endfor; ?>

        <h2>Enrollments</h2>
        <?php for ($i = 0; $i < ROWS_STUDENTS; $i++): ?>
            <div class="inline">
                <strong>Student row <?= $i + 1 ?>:</strong>
                <?php for ($j = 0; $j < ROWS_COURSES; $j++): ?>
                    <label><input type="checkbox" name="enroll[<?= $i ?>][]" value="<?= $j ?>" <?= isset($oldEnroll[$i][$j]) ? 'checked' : '' ?>> course row <?= $j + 1 ?></label>
                <?php endfor; ?>
            </div>
        <?php endfor; ?>

        <button type="submit">Process</button>
        <a class="btn light" href="">Clear</a>
    </form>

    <?php if ($submitted): ?>
        <h2>Students (<?= count($students) ?>)</h2>
        <?= renderTable(['ID', 'Name', 'Email', 'Department'], $students) ?>

        <h2>Courses (<?= count($courses) ?>)</h2>
        <?= renderTable(['Code', 'Title', 'Credits'], $courses) ?>

        <h2>Enrollments (<?= count($enrollments) ?>)</h2>
        <?= renderTable(['Student', 'Course', 'Credits'], $enrollments) ?>

        <?php if ($credits !== []): ?>
            <h2>Total credits per student</h2>
            <table>
                <tr><th>Student</th><th>Total credits</th></tr>
                <?php foreach ($students as $s): if (!isset($credits[$s->getId()])) { continue; } ?>
                    <tr><td><?= e($s->getName()) ?> (<?= e($s->role()) ?>)</td><td><?= $credits[$s->getId()] ?></td></tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    <?php endif; ?>
</main>
</body>
</html>

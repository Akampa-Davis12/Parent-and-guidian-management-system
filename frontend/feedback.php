<?php

require_once __DIR__ . "/../backend/config/database.php";
require_once __DIR__ . "/../backend/config/auth.php";

if (($_SESSION['user']['type'] ?? '') === 'staff') {
    refresh_staff_session();
}

if (!isset($_SESSION["feedback_captcha_answer"])) {
    $_SESSION["feedback_captcha_left"] = random_int(2, 9);
    $_SESSION["feedback_captcha_right"] = random_int(1, 9);
    $_SESSION["feedback_captcha_answer"] = $_SESSION["feedback_captcha_left"] + $_SESSION["feedback_captcha_right"];
}
if (!isset($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";
$error = "";
$isStaff = is_staff();
$canManageFeedback = role_can('feedback.manage');

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["submit_feedback"])) {
    $name = trim($_POST["name"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $category = $_POST["category"] ?? "";
    $feedbackText = trim($_POST["feedback"] ?? "");
    $captcha = trim($_POST["captcha"] ?? "");
    $categories = ["Enquiry", "Suggestion", "Compliment", "Complaint"];

    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        $error = "Your form expired. Please refresh and try again.";
    } elseif ($name === "" || $phone === "" || $feedbackText === "" || !in_array($category, $categories, true)) {
        $error = "Name, phone, category and message are required.";
    } elseif (!hash_equals((string) $_SESSION["feedback_captcha_answer"], $captcha)) {
        $error = "The answer to the security question is incorrect.";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO feedback (name, phone, email, category, message, status) VALUES (?, ?, ?, ?, ?, 'Received')");
            $stmt->execute([$name, $phone, $email ?: null, $category, $feedbackText]);
            $message = "Thank you. Your message has been received by the school.";
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
        } catch (PDOException $e) {
            $error = "Unable to submit your message right now. Please try again later.";
        }
    }

    $_SESSION["feedback_captcha_left"] = random_int(2, 9);
    $_SESSION["feedback_captcha_right"] = random_int(1, 9);
    $_SESSION["feedback_captcha_answer"] = $_SESSION["feedback_captcha_left"] + $_SESSION["feedback_captcha_right"];
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && $canManageFeedback && isset($_POST["assign_feedback"]) && hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
    $feedbackId = (int) ($_POST["feedback_id"] ?? 0);
    $staffId = (int) ($_POST["assigned_staff_id"] ?? 0);
    $stmt = $pdo->prepare("UPDATE feedback SET assigned_staff_id = ? WHERE feedback_id = ? AND archived_at IS NULL");
    $stmt->execute([$staffId > 0 ? $staffId : null, $feedbackId]);
    write_audit_log($pdo, 'feedback_assigned', 'feedback', $feedbackId, $staffId > 0 ? 'Staff ID ' . $staffId : 'Unassigned');
}

$feedback = $canManageFeedback ? $pdo->query("SELECT f.*, s.first_name AS assigned_first_name, s.last_name AS assigned_last_name FROM feedback f LEFT JOIN staff s ON s.staff_id = f.assigned_staff_id WHERE f.archived_at IS NULL ORDER BY f.feedback_id DESC")->fetchAll() : [];
$feedbackStaff = $canManageFeedback ? $pdo->query("SELECT staff_id, first_name, last_name FROM staff ORDER BY last_name, first_name")->fetchAll() : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact the School | PGMS</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="feedback-page">
    <header class="feedback-header"><a href="index.php">&#8592; PGMS home</a><?php if ($isStaff): ?><a href="dashboard.php">Staff dashboard</a><?php endif; ?></header>
    <main class="feedback-layout">
        <section class="feedback-intro"><p class="portal-kicker">Contact and feedback</p><h1>We’re listening.</h1><p>Send an enquiry, suggestion, compliment or complaint. A phone number helps the school match your message to the right parent record.</p><p class="feedback-contact-note">For urgent matters, please contact the school office directly.</p></section>
        <section class="feedback-form-panel">
            <h2>Write to the school</h2>
            <?php if ($message): ?><div class="alert alert-success" role="status"><?= h($message) ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= h($error) ?></div><?php endif; ?>
            <form method="POST" action="feedback.php">
                <input type="hidden" name="csrf_token" value="<?= h($_SESSION["csrf_token"]) ?>">
                <div class="form-group"><label for="name">Your name</label><input id="name" type="text" name="name" autocomplete="name" required></div>
                <div class="form-group"><label for="phone">Phone number</label><input id="phone" type="tel" name="phone" autocomplete="tel" required><small>Used only to help identify the related parent record.</small></div>
                <div class="form-group"><label for="email">Email <span>(optional)</span></label><input id="email" type="email" name="email" autocomplete="email"></div>
                <div class="form-group"><label for="category">Message type</label><select id="category" name="category" required><option value="">Choose one</option><option>Enquiry</option><option>Suggestion</option><option>Compliment</option><option>Complaint</option></select></div>
                <div class="form-group"><label for="feedback">Your message</label><textarea id="feedback" name="feedback" rows="5" required></textarea></div>
                <div class="form-group captcha-group"><label for="captcha">Security check: <?= (int) $_SESSION["feedback_captcha_left"] ?> + <?= (int) $_SESSION["feedback_captcha_right"] ?> = ?</label><input id="captcha" type="number" name="captcha" inputmode="numeric" required></div>
                <button type="submit" name="submit_feedback" class="btn btn-primary">Send message</button>
            </form>
        </section>
        <?php if ($canManageFeedback): ?>
            <section class="feedback-staff-list"><div class="portal-section-heading"><div><p class="portal-kicker">Staff view</p><h2>Open feedback</h2></div></div>
                <?php if ($feedback): ?><div class="table-container"><table><thead><tr><th>Received</th><th>Sender</th><th>Phone</th><th>Type / message</th><th>Assigned staff</th><th>Status</th></tr></thead><tbody>
                    <?php foreach ($feedback as $item): ?>
                    <tr><td><?= h(date("Y-m-d", strtotime($item["created_at"]))) ?></td><td><?= h($item["name"]) ?></td><td><?= h($item["phone"]) ?></td><td><strong><?= h($item["category"]) ?></strong><br><?= h($item["message"]) ?></td>
                    <td><form method="POST"><input type="hidden" name="csrf_token" value="<?= h($_SESSION["csrf_token"]) ?>"><input type="hidden" name="feedback_id" value="<?= (int) $item["feedback_id"] ?>"><select name="assigned_staff_id" aria-label="Assign feedback to staff"><option value="0">Unassigned</option><?php foreach ($feedbackStaff as $staffMember): ?><option value="<?= (int) $staffMember["staff_id"] ?>" <?= (int) ($item["assigned_staff_id"] ?? 0) === (int) $staffMember["staff_id"] ? "selected" : "" ?>><?= h($staffMember["first_name"] . " " . $staffMember["last_name"]) ?></option><?php endforeach; ?></select><button class="btn btn-secondary" name="assign_feedback" value="1">Assign</button></form><?php if ($item["assigned_first_name"]): ?><small>Assigned to <?= h($item["assigned_first_name"] . " " . $item["assigned_last_name"]) ?></small><?php endif; ?></td>
                    <td><?= h($item["status"]) ?></td></tr>
                    <?php endforeach; ?>
                </tbody></table></div><?php else: ?><p>No open feedback records.</p><?php endif; ?>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>

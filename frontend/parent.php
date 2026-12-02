<?php

require_once __DIR__ . "/../backend/config/database.php";
require_once __DIR__ . "/../backend/config/auth.php";

require_login();
if (!is_parent()) {
    header("Location: dashboard.php");
    exit;
}

$user = $_SESSION["user"];
$parentId = (int) $user["parent_id"];
$accountStatus = $pdo->prepare("SELECT is_active FROM parent_accounts WHERE account_id = ? AND parent_id = ? LIMIT 1");
$accountStatus->execute([(int) ($user['id'] ?? 0), $parentId]);
if (!(int) $accountStatus->fetchColumn()) {
    unset($_SESSION['user']);
    session_regenerate_id(true);
    header('Location: parent_login.php');
    exit;
}
$profileMessage = "";
$profileError = "";
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["send_parent_message"])) {
    $studentId = (int) ($_POST["student_id"] ?? 0);
    $content = trim($_POST["message"] ?? "");
    $linkedStudent = $pdo->prepare("SELECT 1 FROM parent_student_links WHERE parent_id = ? AND student_id = ? AND status = 'Active' LIMIT 1");
    $linkedStudent->execute([$parentId, $studentId]);
    if ($content === "" || !$linkedStudent->fetchColumn()) {
        $profileError = "Choose one of your linked children and enter a message.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO parent_messages (parent_id, student_id, sender_type, sender_user_id, message, direction, body) VALUES (?, ?, 'Parent', ?, ?, 'Parent to School', ?)");
        $stmt->execute([$parentId, $studentId, (int) ($user['id'] ?? 0), $content, $content]);
        $messageId = (int) $pdo->lastInsertId();
        $pdo->prepare("UPDATE parent_messages SET thread_id = ? WHERE message_id = ?")->execute([$messageId, $messageId]);
        write_audit_log($pdo, 'parent_message_sent', 'student', $studentId);
        $profileMessage = "Your message has been sent to the school.";
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["reply_staff_message"])) {
    $threadId = (int) ($_POST["thread_id"] ?? 0);
    $content = trim($_POST["message"] ?? "");
    $thread = $pdo->prepare("SELECT pm.student_id FROM parent_messages pm INNER JOIN parent_student_links l ON l.parent_id = pm.parent_id AND l.student_id = pm.student_id WHERE pm.thread_id = ? AND pm.parent_id = ? AND l.status = 'Active' LIMIT 1");
    $thread->execute([$threadId, $parentId]);
    $studentId = (int) ($thread->fetchColumn() ?: 0);
    if ($content === "" || $studentId < 1) {
        $profileError = "That conversation is no longer available.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO parent_messages (thread_id, parent_id, student_id, sender_type, sender_user_id, message, direction, body) VALUES (?, ?, ?, 'Parent', ?, ?, 'Parent to School', ?)");
        $stmt->execute([$threadId, $parentId, $studentId, (int) ($user['id'] ?? 0), $content, $content]);
        write_audit_log($pdo, 'parent_message_replied', 'student', $studentId);
        $profileMessage = "Your reply has been sent.";
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["send_fee_message"])) {
    $studentId = (int) ($_POST["student_id"] ?? 0);
    $content = trim((string) ($_POST["body"] ?? ""));
    $linkedStudent = $pdo->prepare("SELECT 1 FROM parent_student_links WHERE parent_id = ? AND student_id = ? AND status = 'Active' LIMIT 1");
    $linkedStudent->execute([$parentId, $studentId]);
    if (!hash_equals($_SESSION["csrf_token"], (string) ($_POST["csrf_token"] ?? ""))) {
        $profileError = "Your form expired. Please refresh and try again.";
    } elseif ($content === "" || strlen($content) > 5000 || !$linkedStudent->fetchColumn()) {
        $profileError = "Choose one of your linked children and enter a message of up to 5,000 characters.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO fee_messages (parent_id, student_id, sender_type, sender_user_id, body) VALUES (?, ?, 'Parent', ?, ?)");
        $stmt->execute([$parentId, $studentId, (int) ($user['id'] ?? 0), $content]);
        $messageId = (int) $pdo->lastInsertId();
        $pdo->prepare("UPDATE fee_messages SET thread_id = ? WHERE message_id = ?")->execute([$messageId, $messageId]);
        write_audit_log($pdo, 'fee_message_sent', 'student', $studentId);
        $profileMessage = "Your finance message has been sent to the bursar.";
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["reply_fee_message"])) {
    $threadId = (int) ($_POST["thread_id"] ?? 0);
    $content = trim((string) ($_POST["body"] ?? ""));
    $thread = $pdo->prepare("SELECT fm.student_id FROM fee_messages fm INNER JOIN parent_student_links l ON l.parent_id = fm.parent_id AND l.student_id = fm.student_id WHERE fm.thread_id = ? AND fm.parent_id = ? AND l.status = 'Active' LIMIT 1");
    $thread->execute([$threadId, $parentId]);
    $studentId = (int) ($thread->fetchColumn() ?: 0);
    if (!hash_equals($_SESSION["csrf_token"], (string) ($_POST["csrf_token"] ?? ""))) {
        $profileError = "Your form expired. Please refresh and try again.";
    } elseif ($content === "" || strlen($content) > 5000 || $studentId < 1) {
        $profileError = "That finance conversation is no longer available.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO fee_messages (thread_id, parent_id, student_id, sender_type, sender_user_id, body) VALUES (?, ?, ?, 'Parent', ?, ?)");
        $stmt->execute([$threadId, $parentId, $studentId, (int) ($user['id'] ?? 0), $content]);
        write_audit_log($pdo, 'fee_message_replied', 'student', $studentId);
        $profileMessage = "Your finance reply has been sent.";
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["submit_payment_notice"])) {
    $studentId = (int) ($_POST["student_id"] ?? 0);
    $amount = filter_var($_POST["payment_amount"] ?? null, FILTER_VALIDATE_FLOAT);
    $paymentDate = trim((string) ($_POST["payment_date"] ?? ""));
    $method = trim((string) ($_POST["payment_method"] ?? ""));
    $reference = trim((string) ($_POST["payment_reference"] ?? ""));
    $validPaymentMethods = ["Cash", "Bank Transfer", "Mobile Money", "Other"];
    $linkedStudent = $pdo->prepare("SELECT 1 FROM parent_student_links WHERE parent_id = ? AND student_id = ? AND status = 'Active' LIMIT 1");
    $linkedStudent->execute([$parentId, $studentId]);
    $dateParts = explode('-', $paymentDate);
    $validDate = count($dateParts) === 3 && checkdate((int) $dateParts[1], (int) $dateParts[2], (int) $dateParts[0]);
    if (!hash_equals($_SESSION["csrf_token"], (string) ($_POST["csrf_token"] ?? ""))) {
        $profileError = "Your form expired. Please refresh and try again.";
    } elseif (!$linkedStudent->fetchColumn() || $amount === false || $amount <= 0 || floor((float) $amount) !== (float) $amount || !$validDate || !in_array($method, $validPaymentMethods, true) || strlen($reference) > 120 || (in_array($method, ["Bank Transfer", "Mobile Money"], true) && $reference === "")) {
        $profileError = "Enter a valid payment amount, date, method, and transaction reference when required.";
    } else {
        $balanceStmt = $pdo->prepare("SELECT COALESCE((SELECT SUM(amount) FROM fee_charges WHERE student_id = ? AND status = 'Active'), 0) - COALESCE((SELECT SUM(amount) FROM fee_payments WHERE student_id = ? AND status = 'Received'), 0) - COALESCE((SELECT SUM(amount) FROM fee_payments WHERE student_id = ? AND status = 'Pending'), 0)");
        $balanceStmt->execute([$studentId, $studentId, $studentId]);
        if ((float) $amount > max(0, (float) $balanceStmt->fetchColumn())) {
            $profileError = "The payment amount is higher than the available balance.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO fee_payments (student_id, amount, payment_date, method, reference, status, submitted_by) VALUES (?, ?, ?, ?, ?, 'Pending', ?)");
            $stmt->execute([$studentId, number_format((float) $amount, 2, '.', ''), $paymentDate, $method, $reference ?: null, (int) ($user['id'] ?? 0)]);
            $paymentId = (int) $pdo->lastInsertId();
            write_audit_log($pdo, 'fee_payment_notice_submitted', 'fee_payment', $paymentId);
            $profileMessage = "Payment details submitted. Your balance will update after the bursar confirms receipt.";
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["comment_on_mark"])) {
    $markId = (int) ($_POST["mark_id"] ?? 0);
    $comment = trim((string) ($_POST["comment"] ?? ""));
    if (!hash_equals($_SESSION["csrf_token"], (string) ($_POST["csrf_token"] ?? ""))) {
        $profileError = "Your form expired. Please refresh and try again.";
    } elseif ($comment === "" || strlen($comment) > 2000) {
        $profileError = "Enter a comment of up to 2,000 characters.";
    } else {
        $markAccess = $pdo->prepare("SELECT m.student_id FROM student_marks m INNER JOIN parent_student_links l ON l.student_id = m.student_id INNER JOIN students s ON s.student_id = m.student_id WHERE m.mark_id = ? AND l.parent_id = ? AND l.status = 'Active' AND l.receives_reports = 1 AND s.archived_at IS NULL LIMIT 1");
        $markAccess->execute([$markId, $parentId]);
        $studentId = (int) ($markAccess->fetchColumn() ?: 0);
        if ($studentId < 1) {
            $profileError = "That result is not available for your account.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO mark_comments (mark_id, parent_id, comment) VALUES (?, ?, ?)");
            $stmt->execute([$markId, $parentId, $comment]);
            write_audit_log($pdo, 'parent_mark_comment_added', 'student', $studentId);
            $profileMessage = "Your comment has been sent to the teacher.";
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["respond_consent"])) {
    $consentId = (int) ($_POST["consent_id"] ?? 0);
    $response = trim($_POST["response"] ?? "");
    if (!in_array($response, ["Granted", "Denied"], true)) {
        $profileError = "Choose whether to grant or deny the consent request.";
    } else {
        $stmt = $pdo->prepare("UPDATE consents co INNER JOIN parent_student_links l ON l.student_id = co.student_id AND l.parent_id = co.parent_id SET co.response = ?, co.response_date = CURDATE(), co.updated_at = NOW() WHERE co.consent_id = ? AND co.parent_id = ? AND l.status = 'Active'");
        $stmt->execute([$response, $consentId, $parentId]);
        if ($stmt->rowCount()) {
            write_audit_log($pdo, 'consent_response_submitted', 'consent', $consentId, $response);
            $profileMessage = "Your consent response has been recorded.";
        } else {
            $profileError = "That consent request is no longer available.";
        }
    }
}
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_profile"])) {
    $altPhone = trim($_POST["alt_phone"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $occupation = trim($_POST["occupation"] ?? "");
    $address = trim($_POST["address"] ?? "");
    $preferredChannel = trim($_POST["preferred_channel"] ?? "Email");
    if ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $profileError = "Enter a valid email address.";
    } elseif (!in_array($preferredChannel, ["Email", "Phone", "SMS", "WhatsApp"], true)) {
        $profileError = "Select a valid preferred contact channel.";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE parents
                SET alt_phone = ?, email = ?, occupation = ?, address = ?, preferred_channel = ?, updated_at = NOW()
                WHERE parent_id = ?");
            $stmt->execute([$altPhone, $email, $occupation, $address, $preferredChannel, $parentId]);
            write_audit_log($pdo, 'parent_contact_updated', 'parent', $parentId);
            $profileMessage = "Your contact details have been updated.";
        } catch (PDOException $e) {
            $profileError = "Unable to update your contact details.";
        }
    }
}
$profileStmt = $pdo->prepare("SELECT alt_phone, email, occupation, address, preferred_channel FROM parents WHERE parent_id = ?");
$profileStmt->execute([$parentId]);
$profile = $profileStmt->fetch() ?: [];
$stmt = $pdo->prepare("SELECT s.student_id, s.first_name, s.last_name, s.admission_number, s.class_name, l.relationship, l.is_primary_contact, l.can_collect, l.receives_reports, c.class_level FROM parent_student_links l INNER JOIN students s ON s.student_id = l.student_id LEFT JOIN classes c ON c.class_id = s.class_id WHERE l.parent_id = ? AND l.status = 'Active' AND s.archived_at IS NULL ORDER BY s.first_name, s.last_name");
$stmt->execute([$parentId]);
$children = $stmt->fetchAll();

$selectedId = (int) ($_GET["child"] ?? $_POST["student_id"] ?? 0);
$selectedChild = null;
foreach ($children as $child) {
    if ((int) $child["student_id"] === $selectedId) {
        $selectedChild = $child;
        break;
    }
}
if (!$selectedChild && $children) {
    $selectedChild = $children[0];
    $selectedId = (int) $selectedChild["student_id"];
}
$childFeeCharges = [];
$childFeePayments = [];
$childFeeTotals = ['charged' => 0.0, 'paid' => 0.0];
$childFeeMessages = [];
if ($selectedId > 0) {
    $feeChargesStmt = $pdo->prepare("SELECT description, amount, due_date, created_at FROM fee_charges WHERE student_id = ? AND status = 'Active' ORDER BY due_date IS NULL, due_date, charge_id DESC");
    $feeChargesStmt->execute([$selectedId]);
    $childFeeCharges = $feeChargesStmt->fetchAll();
    foreach ($childFeeCharges as $feeCharge) {
        $childFeeTotals['charged'] += (float) $feeCharge['amount'];
    }
    $feePaymentsStmt = $pdo->prepare("SELECT receipt_number, amount, payment_date, method, reference, status, void_reason FROM fee_payments WHERE student_id = ? AND status IN ('Pending', 'Received', 'Rejected') ORDER BY payment_date DESC, payment_id DESC");
    $feePaymentsStmt->execute([$selectedId]);
    $childFeePayments = $feePaymentsStmt->fetchAll();
    foreach ($childFeePayments as $feePayment) {
        if ($feePayment['status'] === 'Received') {
            $childFeeTotals['paid'] += (float) $feePayment['amount'];
        }
    }
    $feeMessagesStmt = $pdo->prepare("SELECT fm.* FROM fee_messages fm INNER JOIN parent_student_links l ON l.parent_id = fm.parent_id AND l.student_id = fm.student_id WHERE fm.parent_id = ? AND fm.student_id = ? AND l.status = 'Active' ORDER BY fm.thread_id, fm.message_id");
    $feeMessagesStmt->execute([$parentId, $selectedId]);
    $childFeeMessages = $feeMessagesStmt->fetchAll();
}
$childMarks = [];
if ($selectedId > 0) {
    $markStmt = $pdo->prepare("SELECT m.mark_id, m.subject, m.assessment, m.score, m.max_score, m.created_at, t.term_name FROM student_marks m INNER JOIN parent_student_links l ON l.student_id = m.student_id INNER JOIN students s ON s.student_id = m.student_id LEFT JOIN school_terms t ON t.term_id = m.term_id WHERE m.student_id = ? AND l.parent_id = ? AND l.status = 'Active' AND l.receives_reports = 1 AND s.archived_at IS NULL ORDER BY m.created_at DESC");
    $markStmt->execute([$selectedId, $parentId]);
    $childMarks = $markStmt->fetchAll();
    if ($childMarks) {
        $markIds = array_column($childMarks, 'mark_id');
        $placeholders = implode(',', array_fill(0, count($markIds), '?'));
        $commentStmt = $pdo->prepare("SELECT mark_id, comment, created_at FROM mark_comments WHERE parent_id = ? AND mark_id IN ($placeholders) ORDER BY created_at");
        $commentStmt->execute(array_merge([$parentId], $markIds));
        $commentsByMark = [];
        foreach ($commentStmt->fetchAll() as $commentRow) {
            $commentsByMark[$commentRow['mark_id']][] = $commentRow;
        }
        foreach ($childMarks as &$childMark) {
            $childMark['comments'] = $commentsByMark[$childMark['mark_id']] ?? [];
        }
        unset($childMark);
    }
}
$term = $pdo->query("SELECT term_name FROM school_terms WHERE is_current = 1 ORDER BY term_id DESC LIMIT 1")->fetchColumn();
$announcements = $pdo->query("SELECT title, content, created_at FROM announcements WHERE audience = 'All Parents' AND (expires_at IS NULL OR expires_at >= NOW()) ORDER BY created_at DESC LIMIT 3")->fetchAll();
$meetings = $pdo->query("SELECT title, meeting_date, location FROM meetings WHERE meeting_date >= CURDATE() ORDER BY meeting_date LIMIT 3")->fetchAll();
$parentMessages = $pdo->prepare("SELECT pm.*, s.first_name, s.last_name FROM parent_messages pm INNER JOIN students s ON s.student_id = pm.student_id WHERE pm.parent_id = ? ORDER BY pm.thread_id, pm.message_id");
$parentMessages->execute([$parentId]);
$parentMessages = $parentMessages->fetchAll();
$parentConsents = $pdo->prepare("SELECT co.*, s.first_name, s.last_name FROM consents co INNER JOIN parent_student_links l ON l.student_id = co.student_id AND l.parent_id = co.parent_id INNER JOIN students s ON s.student_id = co.student_id WHERE co.parent_id = ? AND l.status = 'Active' ORDER BY co.created_at DESC");
$parentConsents->execute([$parentId]);
$parentConsents = $parentConsents->fetchAll();

function student_level_label($level): string
{
    $level = strtolower((string) $level);
    if (strpos($level, "nursery") !== false) return "Nursery";
    if (strpos($level, "primary") !== false) return "Primary";
    return $level !== "" ? "Secondary" : "Level not set";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Family Dashboard | PGMS</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="portal-page">
    <div class="portal-shell">
        <aside class="portal-sidebar">
            <a class="portal-brand" href="parent.php"><span class="brand-mark">P</span><span>PGMS<small>Family portal</small></span></a>
            <form class="child-switcher" method="GET" action="parent.php">
                <label for="child-switch">Viewing child</label>
                <select id="child-switch" name="child" onchange="this.form.submit()" <?= !$children ? "disabled" : "" ?>>
                    <?php foreach ($children as $child): ?>
                        <option value="<?= (int) $child["student_id"] ?>" <?= (int) $child["student_id"] === $selectedId ? "selected" : "" ?>><?= h($child["first_name"] . " " . $child["last_name"]) ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
            <nav class="portal-nav" aria-label="Parent portal">
                <a class="active" href="parent.php">Dashboard</a>
                <a href="#my-children">My Children</a>
                <a href="#performance">Performance</a>
                <a href="#fees">Fees &amp; balance</a>
                <a href="#announcements">Announcements</a>
                <a href="#messages">Messages</a>
                <a href="#meetings">Meetings</a>
                <a href="#consents">Consents</a>
                <a href="#feedback">Feedback</a>
                <a href="#profile">My Profile</a>
            </nav>
            <a class="portal-logout" href="logout.php">Log out</a>
        </aside>

        <main class="portal-main">
            <header class="portal-topbar"><div><p class="portal-kicker"><?= h($term ?: "Current term not set") ?></p><h1>Good day, <?= h(explode(" ", $user["name"])[0]) ?></h1></div><span class="portal-avatar" aria-hidden="true"><?= h(strtoupper(substr($user["name"], 0, 1))) ?></span></header>

            <?php if ($profileMessage): ?><div class="alert alert-success"><?= h($profileMessage) ?></div><?php endif; ?>
            <?php if ($profileError): ?><div class="alert alert-danger"><?= h($profileError) ?></div><?php endif; ?>

            <?php if (!$children): ?>
                <section class="portal-empty"><p class="portal-kicker">Learner links</p><h2>No children are linked to this account yet.</h2><p>Please contact the school office to connect your parent account to your learner records.</p></section>
            <?php else: ?>
                <section class="portal-child-heading">
                    <div><p class="portal-kicker">Your learner</p><h2><?= h($selectedChild["first_name"] . " " . $selectedChild["last_name"]) ?></h2><p><?= h($selectedChild["class_name"] ?: "Class not set") ?> <span class="level-label level-<?= strtolower(str_replace(" ", "-", student_level_label($selectedChild["class_level"]))) ?>"><?= h(student_level_label($selectedChild["class_level"])) ?></span></p></div>
                    <a class="portal-outline-button" href="#my-children">View all children</a>
                </section>

                <section class="portal-summary-grid" aria-label="Learner summary">
                    <article class="portal-summary"><span>Admission number</span><strong><?= h($selectedChild["admission_number"] ?: "Not recorded") ?></strong></article>
                    <article class="portal-summary"><span>Your relationship</span><strong><?= h($selectedChild["relationship"]) ?></strong></article>
                    <article class="portal-summary"><span>School notices</span><strong><?= count($announcements) ?> current</strong></article>
                    <article class="portal-summary"><span>Upcoming events</span><strong><?= count($meetings) ?> scheduled</strong></article>
                </section>

                <section class="portal-section" id="fees"><div class="portal-section-heading"><div><p class="portal-kicker">Account statement</p><h2><?= h($selectedChild["first_name"]) ?>'s fees</h2></div></div>
                    <div class="portal-summary-grid"><article class="portal-summary"><span>Total charged</span><strong><?= h(format_ugx($childFeeTotals['charged'])) ?></strong></article><article class="portal-summary"><span>Payments received</span><strong><?= h(format_ugx($childFeeTotals['paid'])) ?></strong></article><article class="portal-summary"><span>Remaining balance</span><strong><?= h(format_ugx(max(0, $childFeeTotals['charged'] - $childFeeTotals['paid']))) ?></strong></article></div>
                    <h3>Charges</h3>
                    <?php if ($childFeeCharges): ?><div class="table-container"><table><thead><tr><th>Description</th><th>Due date</th><th>Amount</th></tr></thead><tbody><?php foreach ($childFeeCharges as $feeCharge): ?><tr><td><?= h($feeCharge['description']) ?></td><td><?= h($feeCharge['due_date'] ?: 'Not set') ?></td><td><?= h(format_ugx($feeCharge['amount'])) ?></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><p class="portal-muted">No fees have been added for this child.</p><?php endif; ?>
                    <h3>Payments</h3>
                    <?php if ($childFeePayments): ?><div class="table-container"><table><thead><tr><th>Receipt / status</th><th>Date</th><th>Method</th><th>Amount</th><th>Reference / note</th></tr></thead><tbody><?php foreach ($childFeePayments as $feePayment): ?><tr><td><?= h($feePayment['receipt_number'] ?: $feePayment['status']) ?></td><td><?= h($feePayment['payment_date']) ?></td><td><?= h($feePayment['method']) ?></td><td><?= h(format_ugx($feePayment['amount'])) ?></td><td><?= h($feePayment['reference'] ?: ($feePayment['void_reason'] ?? '')) ?></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><p class="portal-muted">No payments have been submitted.</p><?php endif; ?>
                    <h3>Report a payment</h3><p class="portal-muted">Submit details after paying through a school-approved method. This is not online checkout; your balance changes only after the bursar confirms the payment.</p>
                    <form method="POST"><input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>"><input type="hidden" name="student_id" value="<?= (int) $selectedId ?>"><div class="cards"><div class="form-group"><label for="reported-payment-amount">Amount (UGX)</label><input id="reported-payment-amount" name="payment_amount" type="number" min="1" step="1" required></div><div class="form-group"><label for="reported-payment-date">Payment date</label><input id="reported-payment-date" name="payment_date" type="date" value="<?= h(date('Y-m-d')) ?>" required></div><div class="form-group"><label for="reported-payment-method">Method</label><select id="reported-payment-method" name="payment_method" required><option>Cash</option><option>Bank Transfer</option><option>Mobile Money</option><option>Other</option></select></div><div class="form-group"><label for="reported-payment-reference">Transaction reference (required for transfer/mobile money)</label><input id="reported-payment-reference" name="payment_reference" maxlength="120"></div></div><button class="btn btn-primary" type="submit" name="submit_payment_notice">Submit payment details</button></form>
                    <h3>Message the bursar</h3>
                    <form method="POST"><input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>"><input type="hidden" name="student_id" value="<?= (int) $selectedId ?>"><div class="form-group"><label for="fee-message-body">Your message about fees</label><textarea id="fee-message-body" name="body" maxlength="5000" required></textarea></div><button class="btn btn-primary" type="submit" name="send_fee_message">Send to bursar</button></form>
                    <?php if ($childFeeMessages): ?><div class="portal-message-list"><?php foreach ($childFeeMessages as $feeMessage): ?><article class="card"><p><strong><?= $feeMessage['sender_type'] === 'Parent' ? 'You' : 'Bursar' ?></strong> · <?= h($feeMessage['created_at']) ?></p><p><?= nl2br(h($feeMessage['body'])) ?></p><?php if ($feeMessage['sender_type'] === 'Staff'): ?><form method="POST"><input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>"><input type="hidden" name="thread_id" value="<?= (int) $feeMessage['thread_id'] ?>"><div class="form-group"><label>Reply</label><textarea name="body" maxlength="5000" required></textarea></div><button class="btn btn-secondary" type="submit" name="reply_fee_message">Reply to bursar</button></form><?php endif; ?></article><?php endforeach; ?></div><?php endif; ?>
                </section>

                <section class="portal-section" id="performance"><div class="portal-section-heading"><div><p class="portal-kicker">Learning progress</p><h2><?= h($selectedChild["first_name"]) ?>'s performance</h2></div></div>
                    <?php if ($childMarks): ?>
                        <?php foreach ($childMarks as $childMark): ?>
                            <article class="card"><h3><?= h($childMark['subject']) ?> · <?= h($childMark['assessment']) ?></h3><p><strong>Score:</strong> <?= h($childMark['score']) ?> / <?= h($childMark['max_score']) ?> · <strong>Term:</strong> <?= h($childMark['term_name'] ?: 'Not set') ?></p><p><small>Recorded <?= h($childMark['created_at']) ?></small></p>
                                <?php foreach ($childMark['comments'] as $commentRow): ?><p><strong>Your comment</strong> · <?= h($commentRow['created_at']) ?><br><?= nl2br(h($commentRow['comment'])) ?></p><?php endforeach; ?>
                                <form method="POST"><input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>"><input type="hidden" name="mark_id" value="<?= (int) $childMark['mark_id'] ?>"><div class="form-group"><label>Comment for the teacher</label><textarea name="comment" maxlength="2000" required></textarea></div><button class="btn btn-secondary" type="submit" name="comment_on_mark">Send comment</button></form>
                            </article>
                        <?php endforeach; ?>
                    <?php else: ?><p class="portal-muted">The school has not added any marks for this learner yet.</p><?php endif; ?>
                </section>

                <section class="portal-content-grid">
                    <div class="portal-section" id="announcements"><div class="portal-section-heading"><div><p class="portal-kicker">For all families</p><h2>Latest announcements</h2></div></div>
                        <?php if ($announcements): ?>
                            <div class="portal-notices"><?php foreach ($announcements as $announcement): ?><article><time><?= h(date("M j", strtotime($announcement["created_at"]))) ?></time><div><h3><?= h($announcement["title"]) ?></h3><p><?= nl2br(h($announcement["content"])) ?></p></div></article><?php endforeach; ?></div>
                        <?php else: ?><p class="portal-muted">There are no current school-wide announcements.</p><?php endif; ?>
                    </div>
                    <div class="portal-section" id="meetings"><div class="portal-section-heading"><div><p class="portal-kicker">Coming up</p><h2>Meetings &amp; open days</h2></div></div>
                        <?php if ($meetings): ?><ul class="portal-event-list"><?php foreach ($meetings as $meeting): ?><li><time><?= h(date("M j", strtotime($meeting["meeting_date"]))) ?></time><span><?= h($meeting["title"]) ?><small><?= h($meeting["location"] ?: "School") ?></small></span></li><?php endforeach; ?></ul><?php else: ?><p class="portal-muted">New meeting dates and open days will appear here.</p><?php endif; ?>
                    </div>
                </section>

                <section class="portal-section children-section" id="my-children"><div class="portal-section-heading"><div><p class="portal-kicker">Family records</p><h2>My Children</h2></div></div>
                    <div class="child-record-list"><?php foreach ($children as $child): ?><article class="child-record"><div><span class="level-label level-<?= strtolower(str_replace(" ", "-", student_level_label($child["class_level"]))) ?>"><?= h(student_level_label($child["class_level"])) ?></span><h3><?= h($child["first_name"] . " " . $child["last_name"]) ?></h3><p><?= h($child["class_name"] ?: "Class not set") ?> · <?= h($child["admission_number"] ?: "Admission number not recorded") ?></p></div><div class="child-flags"><span><?= h($child["relationship"]) ?></span><?php if ((int) $child["is_primary_contact"]): ?><span>Primary contact</span><?php endif; ?><?php if ((int) $child["can_collect"]): ?><span>Can collect</span><?php endif; ?><?php if ((int) $child["receives_reports"]): ?><span>Receives reports</span><?php endif; ?></div></article><?php endforeach; ?></div>
                </section>

                <section class="portal-section" id="messages"><div class="portal-section-heading"><div><p class="portal-kicker">School communication</p><h2>Messages</h2></div></div>
                    <form method="POST"><div class="form-group"><label for="message-child">Child</label><select id="message-child" name="student_id" required><?php foreach ($children as $child): ?><option value="<?= (int) $child['student_id'] ?>"><?= h($child['first_name'] . ' ' . $child['last_name']) ?></option><?php endforeach; ?></select></div><div class="form-group"><label for="parent-message">Message</label><textarea id="parent-message" name="message" required></textarea></div><button class="btn btn-primary" type="submit" name="send_parent_message">Send message</button></form>
                    <?php foreach ($parentMessages as $parentMessage): ?><article class="card"><p><strong><?= $parentMessage['sender_type'] === 'Parent' ? 'You' : 'School staff' ?></strong> · <?= h($parentMessage['first_name'] . ' ' . $parentMessage['last_name']) ?> · <?= h($parentMessage['created_at']) ?></p><p><?= nl2br(h($parentMessage['message'])) ?></p><?php if ($parentMessage['sender_type'] === 'Staff'): ?><form method="POST"><input type="hidden" name="thread_id" value="<?= (int) $parentMessage['thread_id'] ?>"><div class="form-group"><label>Reply</label><textarea name="message" required></textarea></div><button class="btn btn-secondary" name="reply_staff_message">Reply</button></form><?php endif; ?></article><?php endforeach; ?>
                </section>
                <section class="portal-section" id="consents"><div class="portal-section-heading"><div><p class="portal-kicker">Family decisions</p><h2>Consent requests</h2></div></div>
                    <?php if ($parentConsents): ?><div class="table-container"><table><thead><tr><th>Child</th><th>Activity</th><th>Response</th><th>Action</th></tr></thead><tbody><?php foreach ($parentConsents as $consent): ?><tr><td><?= h($consent['first_name'] . ' ' . $consent['last_name']) ?></td><td><?= h($consent['activity']) ?></td><td><?= h($consent['response']) ?></td><td><?php if ($consent['response'] === 'Pending'): ?><form method="POST"><input type="hidden" name="consent_id" value="<?= (int) $consent['consent_id'] ?>"><select name="response"><option value="Granted">Grant</option><option value="Denied">Deny</option></select><button class="btn btn-primary" name="respond_consent">Submit</button></form><?php else: ?>Recorded<?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><p class="portal-muted">There are no current consent requests.</p><?php endif; ?>
                </section>
                <section class="portal-section portal-coming-soon" id="feedback"><h2>Feedback</h2><p>Send an enquiry, suggestion, compliment or concern to the school.</p><a href="feedback.php">Open feedback form &#8594;</a></section>
            <?php endif; ?>
            <section class="portal-section" id="profile"><div class="portal-section-heading"><div><p class="portal-kicker">Account details</p><h2>My Profile</h2></div></div>
                <form method="POST"><div class="cards">
                    <div class="form-group"><label for="profile-alt-phone">Alternative phone</label><input id="profile-alt-phone" type="text" name="alt_phone" value="<?= h($profile["alt_phone"] ?? "") ?>"></div>
                    <div class="form-group"><label for="profile-email">Email</label><input id="profile-email" type="email" name="email" value="<?= h($profile["email"] ?? "") ?>"></div>
                    <div class="form-group"><label for="profile-occupation">Occupation</label><input id="profile-occupation" type="text" name="occupation" value="<?= h($profile["occupation"] ?? "") ?>"></div>
                    <div class="form-group"><label for="profile-address">Address</label><input id="profile-address" type="text" name="address" value="<?= h($profile["address"] ?? "") ?>"></div>
                    <div class="form-group"><label for="profile-channel">Preferred contact</label><select id="profile-channel" name="preferred_channel"><?php foreach (["Email", "Phone", "SMS", "WhatsApp"] as $channel): ?><option value="<?= h($channel) ?>" <?= ($profile["preferred_channel"] ?? "Email") === $channel ? "selected" : "" ?>><?= h($channel) ?></option><?php endforeach; ?></select></div>
                </div><button class="btn btn-primary" type="submit" name="update_profile">Save contact details</button></form>
            </section>
            <footer class="portal-footer">PGMS Family Portal <span>Private family information</span></footer>
        </main>
    </div>
</body>
</html>

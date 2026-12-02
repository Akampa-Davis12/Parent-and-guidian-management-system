<?php

require_once __DIR__ . "/../backend/config/database.php";
require_once __DIR__ . "/../backend/config/auth.php";

require_capability('fees.manage');

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$error = '';
$validMethods = ['Cash', 'Bank Transfer', 'Mobile Money', 'Other'];
$isValidDate = static function (string $value): bool {
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value;
};
$selectedStudentId = (int) ($_GET['student_id'] ?? $_POST['student_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        $error = 'Your form expired. Please refresh and try again.';
    } else {
        try {
            if (isset($_POST['add_fee_charge'])) {
                $studentId = (int) ($_POST['student_id'] ?? 0);
                $description = trim((string) ($_POST['description'] ?? ''));
                $amount = filter_var($_POST['amount'] ?? null, FILTER_VALIDATE_FLOAT);
                $dueDate = trim((string) ($_POST['due_date'] ?? ''));
                $termId = (int) ($_POST['term_id'] ?? 0);
                $studentCheck = $pdo->prepare("SELECT 1 FROM students WHERE student_id = ? AND archived_at IS NULL");
                $studentCheck->execute([$studentId]);
                if (!$studentCheck->fetchColumn() || $description === '' || strlen($description) > 180 || $amount === false || $amount <= 0 || floor((float) $amount) !== (float) $amount || ($dueDate !== '' && !$isValidDate($dueDate))) {
                    throw new RuntimeException('Enter a valid student, fee description, amount, and due date.');
                }
                if ($termId > 0) {
                    $termCheck = $pdo->prepare("SELECT 1 FROM school_terms WHERE term_id = ?");
                    $termCheck->execute([$termId]);
                    if (!$termCheck->fetchColumn()) {
                        throw new RuntimeException('Select a valid school term.');
                    }
                }
                $stmt = $pdo->prepare("INSERT INTO fee_charges (student_id, term_id, description, amount, due_date, created_by) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$studentId, $termId ?: null, $description, number_format((float) $amount, 2, '.', ''), $dueDate ?: null, (int) ($_SESSION['user']['id'] ?? 0)]);
                $chargeId = (int) $pdo->lastInsertId();
                write_audit_log($pdo, 'fee_charge_created', 'fee_charge', $chargeId, $description);
                $selectedStudentId = $studentId;
                $message = 'Fee charge added.';
            } elseif (isset($_POST['record_payment'])) {
                $studentId = (int) ($_POST['student_id'] ?? 0);
                $amount = filter_var($_POST['amount'] ?? null, FILTER_VALIDATE_FLOAT);
                $paymentDate = trim((string) ($_POST['payment_date'] ?? ''));
                $method = trim((string) ($_POST['method'] ?? ''));
                $reference = trim((string) ($_POST['reference'] ?? ''));
                $studentCheck = $pdo->prepare("SELECT 1 FROM students WHERE student_id = ? AND archived_at IS NULL");
                $studentCheck->execute([$studentId]);
                if (!$studentCheck->fetchColumn() || $amount === false || $amount <= 0 || floor((float) $amount) !== (float) $amount || !in_array($method, $validMethods, true) || !$isValidDate($paymentDate) || strlen($reference) > 120) {
                    throw new RuntimeException('Enter a valid student, payment amount, date, and method.');
                }
                $balanceStmt = $pdo->prepare("SELECT COALESCE((SELECT SUM(amount) FROM fee_charges WHERE student_id = ? AND status = 'Active'), 0) - COALESCE((SELECT SUM(amount) FROM fee_payments WHERE student_id = ? AND status = 'Received'), 0) - COALESCE((SELECT SUM(amount) FROM fee_payments WHERE student_id = ? AND status = 'Pending'), 0)");
                $balanceStmt->execute([$studentId, $studentId, $studentId]);
                $balance = max(0, (float) $balanceStmt->fetchColumn());
                if ((float) $amount > $balance) {
                    throw new RuntimeException('Payment exceeds the current outstanding balance.');
                }
                $receiptNumber = 'RCPT-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
                $pdo->beginTransaction();
                $stmt = $pdo->prepare("INSERT INTO fee_payments (receipt_number, student_id, amount, payment_date, method, reference, received_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$receiptNumber, $studentId, number_format((float) $amount, 2, '.', ''), $paymentDate, $method, $reference ?: null, (int) ($_SESSION['user']['id'] ?? 0)]);
                $paymentId = (int) $pdo->lastInsertId();
                write_audit_log($pdo, 'fee_payment_recorded', 'fee_payment', $paymentId, $receiptNumber);
                $pdo->commit();
                $selectedStudentId = $studentId;
                $message = 'Payment recorded. Receipt: ' . $receiptNumber;
            } elseif (isset($_POST['confirm_parent_payment'])) {
                $paymentId = (int) ($_POST['payment_id'] ?? 0);
                $pdo->beginTransaction();
                $paymentStmt = $pdo->prepare("SELECT student_id, amount FROM fee_payments WHERE payment_id = ? AND status = 'Pending' FOR UPDATE");
                $paymentStmt->execute([$paymentId]);
                $pendingPayment = $paymentStmt->fetch();
                if (!$pendingPayment) {
                    throw new RuntimeException('That payment notice is no longer pending.');
                }
                $balanceStmt = $pdo->prepare("SELECT COALESCE((SELECT SUM(amount) FROM fee_charges WHERE student_id = ? AND status = 'Active'), 0) - COALESCE((SELECT SUM(amount) FROM fee_payments WHERE student_id = ? AND status = 'Received'), 0)");
                $balanceStmt->execute([$pendingPayment['student_id'], $pendingPayment['student_id']]);
                if ((float) $pendingPayment['amount'] > max(0, (float) $balanceStmt->fetchColumn())) {
                    throw new RuntimeException('The outstanding balance changed. Review the student account before confirming this payment.');
                }
                $receiptNumber = 'RCPT-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
                $update = $pdo->prepare("UPDATE fee_payments SET status = 'Received', receipt_number = ?, received_by = ? WHERE payment_id = ? AND status = 'Pending'");
                $update->execute([$receiptNumber, (int) ($_SESSION['user']['id'] ?? 0), $paymentId]);
                write_audit_log($pdo, 'fee_payment_confirmed', 'fee_payment', $paymentId, $receiptNumber);
                $pdo->commit();
                $message = 'Payment confirmed. Receipt: ' . $receiptNumber;
            } elseif (isset($_POST['reject_parent_payment'])) {
                $paymentId = (int) ($_POST['payment_id'] ?? 0);
                $reason = trim((string) ($_POST['reason'] ?? ''));
                if ($reason === '' || strlen($reason) > 500) {
                    throw new RuntimeException('Enter a reason of up to 500 characters to reject this payment notice.');
                }
                $stmt = $pdo->prepare("UPDATE fee_payments SET status = 'Rejected', void_reason = ? WHERE payment_id = ? AND status = 'Pending'");
                $stmt->execute([$reason, $paymentId]);
                if (!$stmt->rowCount()) {
                    throw new RuntimeException('That payment notice is no longer pending.');
                }
                write_audit_log($pdo, 'fee_payment_rejected', 'fee_payment', $paymentId, $reason);
                $message = 'Payment notice rejected.';
            } elseif (isset($_POST['void_fee_charge'])) {
                $chargeId = (int) ($_POST['charge_id'] ?? 0);
                $reason = trim((string) ($_POST['reason'] ?? ''));
                if ($reason === '' || strlen($reason) > 500) {
                    throw new RuntimeException('Enter a reason of up to 500 characters to void this charge.');
                }
                $chargeStmt = $pdo->prepare("SELECT student_id, amount FROM fee_charges WHERE charge_id = ? AND status = 'Active'");
                $chargeStmt->execute([$chargeId]);
                $charge = $chargeStmt->fetch();
                if (!$charge) {
                    throw new RuntimeException('That fee charge is no longer active.');
                }
                $totalsStmt = $pdo->prepare("SELECT COALESCE((SELECT SUM(amount) FROM fee_charges WHERE student_id = ? AND status = 'Active'), 0) - ?, COALESCE((SELECT SUM(amount) FROM fee_payments WHERE student_id = ? AND status IN ('Received', 'Pending')), 0)");
                $totalsStmt->execute([$charge['student_id'], $charge['amount'], $charge['student_id']]);
                [$remainingCharges, $committedPayments] = $totalsStmt->fetch(PDO::FETCH_NUM);
                if ((float) $remainingCharges < (float) $committedPayments) {
                    throw new RuntimeException('This charge cannot be voided while payments depend on it. Resolve the payments first.');
                }
                $stmt = $pdo->prepare("UPDATE fee_charges SET status = 'Voided', void_reason = ? WHERE charge_id = ? AND status = 'Active'");
                $stmt->execute([$reason, $chargeId]);
                if (!$stmt->rowCount()) {
                    throw new RuntimeException('That fee charge is no longer active.');
                }
                write_audit_log($pdo, 'fee_charge_voided', 'fee_charge', $chargeId, $reason);
                $message = 'Fee charge voided.';
            } elseif (isset($_POST['void_payment'])) {
                $paymentId = (int) ($_POST['payment_id'] ?? 0);
                $reason = trim((string) ($_POST['reason'] ?? ''));
                if ($reason === '' || strlen($reason) > 500) {
                    throw new RuntimeException('Enter a reason of up to 500 characters to void this receipt.');
                }
                $stmt = $pdo->prepare("UPDATE fee_payments SET status = 'Voided', void_reason = ? WHERE payment_id = ? AND status = 'Received'");
                $stmt->execute([$reason, $paymentId]);
                if (!$stmt->rowCount()) {
                    throw new RuntimeException('That payment is no longer active.');
                }
                write_audit_log($pdo, 'fee_payment_voided', 'fee_payment', $paymentId, $reason);
                $message = 'Payment voided; the balance has been recalculated.';
            } elseif (isset($_POST['reply_fee_message'])) {
                $threadId = (int) ($_POST['thread_id'] ?? 0);
                $body = trim((string) ($_POST['body'] ?? ''));
                $threadStmt = $pdo->prepare("SELECT parent_id, student_id FROM fee_messages WHERE thread_id = ? ORDER BY message_id LIMIT 1");
                $threadStmt->execute([$threadId]);
                $thread = $threadStmt->fetch();
                if (!$thread || $body === '' || strlen($body) > 5000) {
                    throw new RuntimeException('Enter a reply for a valid finance conversation.');
                }
                $stmt = $pdo->prepare("INSERT INTO fee_messages (thread_id, parent_id, student_id, sender_type, sender_user_id, staff_id, body) VALUES (?, ?, ?, 'Staff', ?, ?, ?)");
                $stmt->execute([$threadId, $thread['parent_id'], $thread['student_id'], (int) ($_SESSION['user']['id'] ?? 0), current_staff_id($pdo) ?: null, $body]);
                write_audit_log($pdo, 'fee_message_replied', 'student', (int) $thread['student_id']);
                $message = 'Finance message reply sent.';
            }
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $exception instanceof RuntimeException ? $exception->getMessage() : 'Unable to save that finance record.';
        }
    }
}

$students = $pdo->query("SELECT s.student_id, s.first_name, s.last_name, s.class_name FROM students s WHERE s.archived_at IS NULL ORDER BY s.last_name, s.first_name")->fetchAll();
if (!$selectedStudentId && $students) {
    $selectedStudentId = (int) $students[0]['student_id'];
}
$terms = $pdo->query("SELECT term_id, term_name FROM school_terms ORDER BY term_id DESC")->fetchAll();
$balances = $pdo->query("SELECT s.student_id, s.first_name, s.last_name, s.class_name, COALESCE(ch.total, 0) AS charged, COALESCE(pay.total, 0) AS paid FROM students s LEFT JOIN (SELECT student_id, SUM(amount) AS total FROM fee_charges WHERE status = 'Active' GROUP BY student_id) ch ON ch.student_id = s.student_id LEFT JOIN (SELECT student_id, SUM(amount) AS total FROM fee_payments WHERE status = 'Received' GROUP BY student_id) pay ON pay.student_id = s.student_id WHERE s.archived_at IS NULL ORDER BY s.last_name, s.first_name")->fetchAll();
$charges = $pdo->query("SELECT fc.*, s.first_name, s.last_name FROM fee_charges fc INNER JOIN students s ON s.student_id = fc.student_id ORDER BY fc.created_at DESC LIMIT 100")->fetchAll();
$payments = $pdo->query("SELECT fp.*, s.first_name, s.last_name FROM fee_payments fp INNER JOIN students s ON s.student_id = fp.student_id ORDER BY fp.created_at DESC LIMIT 100")->fetchAll();
$financeMessages = $pdo->query("SELECT fm.*, p.first_name AS parent_first_name, p.last_name AS parent_last_name, s.first_name AS student_first_name, s.last_name AS student_last_name FROM fee_messages fm INNER JOIN parents p ON p.parent_id = fm.parent_id INNER JOIN students s ON s.student_id = fm.student_id ORDER BY fm.thread_id DESC, fm.message_id ASC")->fetchAll();
$messageThreads = [];
foreach ($financeMessages as $financeMessage) {
    $messageThreads[(string) $financeMessage['thread_id']][] = $financeMessage;
}
$formatAmount = 'format_ugx';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finance - PGMS</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="app">
    <aside class="sidebar"><div class="logo"><h2>PGMS</h2><p>School Management</p></div><?php render_staff_navigation(); ?></aside>
    <main class="main">
        <div class="topbar"><h1>Fees and Payments</h1><span><?= h($_SESSION['user']['name']) ?></span></div>
        <?php if ($message): ?><div class="alert alert-success"><?= h($message) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>

        <section class="card">
            <h2>Student balances</h2>
            <div class="table-container"><table><thead><tr><th>Student</th><th>Class</th><th>Total charged</th><th>Payments received</th><th>Balance</th></tr></thead><tbody>
            <?php foreach ($balances as $balance): ?><tr><td><?= h($balance['first_name'] . ' ' . $balance['last_name']) ?></td><td><?= h($balance['class_name'] ?? '') ?></td><td><?= h($formatAmount($balance['charged'])) ?></td><td><?= h($formatAmount($balance['paid'])) ?></td><td><strong><?= h($formatAmount(max(0, (float) $balance['charged'] - (float) $balance['paid']))) ?></strong></td></tr><?php endforeach; ?>
            </tbody></table></div>
        </section>

        <section class="card">
            <h2>Add a fee charge</h2>
            <?php if ($students): ?><form method="POST"><input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                <div class="cards"><div class="form-group"><label for="charge-student">Student</label><select id="charge-student" name="student_id" required><?php foreach ($students as $student): ?><option value="<?= (int) $student['student_id'] ?>" <?= (int) $student['student_id'] === $selectedStudentId ? 'selected' : '' ?>><?= h($student['first_name'] . ' ' . $student['last_name'] . ' · ' . ($student['class_name'] ?? '')) ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label for="charge-description">Description</label><input id="charge-description" name="description" maxlength="180" required></div>
                <div class="form-group"><label for="charge-amount">Amount (UGX)</label><input id="charge-amount" name="amount" type="number" min="1" step="1" required></div>
                <div class="form-group"><label for="charge-term">Term</label><select id="charge-term" name="term_id"><option value="0">No term selected</option><?php foreach ($terms as $termRow): ?><option value="<?= (int) $termRow['term_id'] ?>"><?= h($termRow['term_name']) ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label for="charge-due">Due date</label><input id="charge-due" name="due_date" type="date"></div></div>
                <button class="btn btn-primary" type="submit" name="add_fee_charge">Add charge</button>
            </form><?php else: ?><p>No active students are available.</p><?php endif; ?>
        </section>

        <section class="card">
            <h2>Record a payment</h2>
            <?php if ($students): ?><form method="POST"><input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                <div class="cards"><div class="form-group"><label for="payment-student">Student</label><select id="payment-student" name="student_id" required><?php foreach ($students as $student): ?><option value="<?= (int) $student['student_id'] ?>" <?= (int) $student['student_id'] === $selectedStudentId ? 'selected' : '' ?>><?= h($student['first_name'] . ' ' . $student['last_name'] . ' · ' . ($student['class_name'] ?? '')) ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label for="payment-amount">Amount (UGX)</label><input id="payment-amount" name="amount" type="number" min="1" step="1" required></div>
                <div class="form-group"><label for="payment-date">Payment date</label><input id="payment-date" name="payment_date" type="date" value="<?= h(date('Y-m-d')) ?>" required></div>
                <div class="form-group"><label for="payment-method">Method</label><select id="payment-method" name="method" required><?php foreach ($validMethods as $method): ?><option><?= h($method) ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label for="payment-reference">Transaction reference (optional)</label><input id="payment-reference" name="reference" maxlength="120"></div></div>
                <button class="btn btn-primary" type="submit" name="record_payment">Record payment</button>
            </form><?php else: ?><p>No active students are available.</p><?php endif; ?>
        </section>

        <section class="card"><h2>Recent charges</h2><div class="table-container"><table><thead><tr><th>Student</th><th>Description</th><th>Due</th><th>Amount</th><th>Status</th><th>Action</th></tr></thead><tbody>
        <?php foreach ($charges as $charge): ?><tr><td><?= h($charge['first_name'] . ' ' . $charge['last_name']) ?></td><td><?= h($charge['description']) ?></td><td><?= h($charge['due_date'] ?: 'Not set') ?></td><td><?= h($formatAmount($charge['amount'])) ?></td><td><?= h($charge['status']) ?><?= $charge['void_reason'] ? ': ' . h($charge['void_reason']) : '' ?></td><td><?php if ($charge['status'] === 'Active'): ?><form method="POST"><input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>"><input type="hidden" name="charge_id" value="<?= (int) $charge['charge_id'] ?>"><input name="reason" maxlength="500" placeholder="Reason to void" required><button class="btn btn-secondary" name="void_fee_charge">Void</button></form><?php endif; ?></td></tr><?php endforeach; ?>
        </tbody></table></div></section>

        <section class="card"><h2>Recent payments</h2><div class="table-container"><table><thead><tr><th>Receipt</th><th>Student</th><th>Date</th><th>Method / reference</th><th>Amount</th><th>Status</th><th>Action</th></tr></thead><tbody>
        <?php foreach ($payments as $payment): ?><tr><td><?= h($payment['receipt_number'] ?: 'Pending confirmation') ?></td><td><?= h($payment['first_name'] . ' ' . $payment['last_name']) ?></td><td><?= h($payment['payment_date']) ?></td><td><?= h($payment['method'] . ($payment['reference'] ? ' · ' . $payment['reference'] : '')) ?></td><td><?= h($formatAmount($payment['amount'])) ?></td><td><?= h($payment['status']) ?><?= $payment['void_reason'] ? ': ' . h($payment['void_reason']) : '' ?></td><td><?php if ($payment['status'] === 'Pending'): ?><form method="POST"><input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>"><input type="hidden" name="payment_id" value="<?= (int) $payment['payment_id'] ?>"><button class="btn btn-primary" name="confirm_parent_payment">Confirm received</button></form><form method="POST"><input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>"><input type="hidden" name="payment_id" value="<?= (int) $payment['payment_id'] ?>"><input name="reason" maxlength="500" placeholder="Reason to reject" required><button class="btn btn-secondary" name="reject_parent_payment">Reject notice</button></form><?php elseif ($payment['status'] === 'Received'): ?><form method="POST"><input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>"><input type="hidden" name="payment_id" value="<?= (int) $payment['payment_id'] ?>"><input name="reason" maxlength="500" placeholder="Reason to void" required><button class="btn btn-secondary" name="void_payment">Void</button></form><?php endif; ?></td></tr><?php endforeach; ?>
        </tbody></table></div></section>

        <section class="card"><h2>Parent finance messages</h2>
            <?php if ($messageThreads): foreach ($messageThreads as $threadId => $threadRows): $lastMessage = end($threadRows); ?>
                <article class="card"><p><strong><?= h($lastMessage['parent_first_name'] . ' ' . $lastMessage['parent_last_name']) ?></strong> · <?= h($lastMessage['student_first_name'] . ' ' . $lastMessage['student_last_name']) ?></p>
                    <?php foreach ($threadRows as $threadRow): ?><p><strong><?= $threadRow['sender_type'] === 'Parent' ? 'Parent' : 'Bursar' ?></strong> · <?= h($threadRow['created_at']) ?><br><?= nl2br(h($threadRow['body'])) ?></p><?php endforeach; ?>
                    <form method="POST"><input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>"><input type="hidden" name="thread_id" value="<?= (int) $threadId ?>"><div class="form-group"><label>Reply</label><textarea name="body" maxlength="5000" required></textarea></div><button class="btn btn-primary" type="submit" name="reply_fee_message">Send reply</button></form>
                </article>
            <?php endforeach; else: ?><p>No finance messages yet.</p><?php endif; ?>
        </section>
    </main>
</div>
</body>
</html>
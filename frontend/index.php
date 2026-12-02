<?php

require_once __DIR__ . "/../backend/config/database.php";
require_once __DIR__ . "/../backend/config/auth.php";

if (is_logged_in()) {
    header("Location: " . (is_parent() ? "parent.php" : "dashboard.php"));
    exit;
}

$announcements = $pdo->query("SELECT title, content, created_at FROM announcements WHERE audience = 'All Parents' AND (expires_at IS NULL OR expires_at >= NOW()) ORDER BY created_at DESC LIMIT 3")->fetchAll();
$classes = $pdo->query("SELECT class_name, class_level FROM classes ORDER BY class_level, class_name")->fetchAll();
$staff = $pdo->query("SELECT first_name, last_name, position FROM staff ORDER BY first_name, last_name LIMIT 6")->fetchAll();
$meetings = $pdo->query("SELECT title, meeting_date, location FROM meetings WHERE meeting_date >= CURDATE() ORDER BY meeting_date LIMIT 4")->fetchAll();

$levels = ["Nursery" => [], "Primary" => [], "Secondary" => []];
foreach ($classes as $class) {
    $level = strtolower((string) ($class["class_level"] ?? ""));
    $section = strpos($level, "nursery") !== false ? "Nursery" : (strpos($level, "primary") !== false ? "Primary" : "Secondary");
    $levels[$section][] = $class["class_name"];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="A welcoming school community from nursery through secondary, working together with families.">
    <title>PGMS | Growing together</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="public-site">
    <header class="public-header">
        <a class="school-brand" href="index.php"><span class="brand-mark">P</span><span>PGMS <small>Learning together</small></span></a>
        <nav aria-label="Main navigation">
            <a href="#about">Our school</a>
            <a href="#levels">School levels</a>
            <a href="#notices">Notices</a>
            <a href="#contact">Contact</a>
        </nav>
        <a class="parent-login-link" href="parent_login.php">Parent login <span aria-hidden="true">&#8599;</span></a>
    </header>

    <main>
        <section class="public-hero">
            <div class="hero-copy">
                <p class="eyebrow">A school community for every stage</p>
                <h1>Curious minds.<br><em>Brighter futures.</em></h1>
                <p class="hero-description">A caring place to learn, grow and find your path, from the first classroom to the next big step.</p>
                <a class="hero-action" href="#about">Discover PGMS <span aria-hidden="true">&#8594;</span></a>
            </div>
            <div class="hero-photo" role="img" aria-label="Students learning together in a bright classroom"></div>
            <div class="hero-caption"><span>01 / 03</span><span>Every learner belongs</span></div>
        </section>

        <section class="welcome-strip" id="about">
            <p class="eyebrow">Welcome to PGMS</p>
            <div><h2>Rooted in care.<br>Ready for what’s next.</h2><p>We partner with families to help every learner build confidence, curiosity and the skills to thrive. Our teachers know that a strong education begins with belonging.</p></div>
        </section>

        <section class="levels-section" id="levels">
            <div class="section-heading"><div><p class="eyebrow">One community, every age</p><h2>Find your next chapter</h2></div><p>From first discoveries to future plans, learning grows with your child.</p></div>
            <div class="level-grid">
                <?php foreach ($levels as $level => $names): ?>
                    <article class="level-item level-<?= strtolower($level) ?>">
                        <span class="level-number">0<?= array_search($level, array_keys($levels), true) + 1 ?></span>
                        <h3><?= h($level) ?></h3>
                        <p><?= $names ? h(implode(" · ", $names)) : ($level === "Nursery" ? "A joyful start to learning and friendship." : ($level === "Primary" ? "Strong foundations for a curious mind." : "Growing knowledge, confidence and direction.")) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="notices-section" id="notices">
            <div class="section-heading"><div><p class="eyebrow">From the school</p><h2>Latest notices</h2></div><p>Important updates for our whole school community.</p></div>
            <div class="notice-list">
                <?php if ($announcements): ?>
                    <?php foreach ($announcements as $announcement): ?>
                        <article class="notice-row"><time datetime="<?= h(date('Y-m-d', strtotime($announcement['created_at']))) ?>"><?= h(date('M j, Y', strtotime($announcement['created_at']))) ?></time><div><h3><?= h($announcement["title"]) ?></h3><p><?= nl2br(h($announcement["content"])) ?></p></div><span class="notice-arrow" aria-hidden="true">&#8599;</span></article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="empty-state">There are no current school-wide notices.</p>
                <?php endif; ?>
            </div>
        </section>

        <section class="community-section">
            <div class="community-column">
                <p class="eyebrow">Our people</p><h2>Meet the team</h2>
                <?php if ($staff): ?>
                    <ul class="staff-list"><?php foreach ($staff as $member): ?><li><span><?= h(trim($member["first_name"] . " " . $member["last_name"])) ?></span><small><?= h($member["position"] ?: "School staff") ?></small></li><?php endforeach; ?></ul>
                <?php else: ?><p>Our dedicated teachers and staff are here to help every learner thrive.</p><?php endif; ?>
            </div>
            <div class="community-column calendar-column">
                <p class="eyebrow">Make a date</p><h2>School calendar</h2>
                <?php if ($meetings): ?>
                    <ul class="calendar-list"><?php foreach ($meetings as $meeting): ?><li><time><?= h(date('M j', strtotime($meeting["meeting_date"]))) ?></time><span><?= h($meeting["title"]) ?><small><?= h($meeting["location"] ?: "School event") ?></small></span></li><?php endforeach; ?></ul>
                <?php else: ?><p>Term dates and upcoming open days will be shared here.</p><?php endif; ?>
            </div>
        </section>

        <section class="contact-band" id="contact"><p class="eyebrow">Stay connected</p><h2>We’re here for your family.</h2><p>For enquiries, suggestions, compliments or concerns, our school office would be glad to hear from you.</p><a href="feedback.php">Contact the school <span aria-hidden="true">&#8594;</span></a></section>
    </main>

    <footer class="public-footer"><a class="school-brand" href="index.php"><span class="brand-mark">P</span><span>PGMS <small>Learning together</small></span></a><p>© <?= date("Y") ?> PGMS. All rights reserved.</p><a class="staff-login-link" href="login.php">Staff sign in</a></footer>
</body>
</html>
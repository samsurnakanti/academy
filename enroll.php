<?php
require_once __DIR__ . '/includes/functions.php';
ensure_enrollment_detail_columns();
ensure_course_detail_columns();
$user = current_user();

$courseId = (int) ($_GET['course_id'] ?? $_POST['course_id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM courses WHERE id = ? AND is_active = 1');
$stmt->execute([$courseId]);
$course = $stmt->fetch();

if (!$course) {
    http_response_code(404);
    exit('Program not found.');
}

$requiresProgramPayment = course_requires_payment($course);
$isFreeProgram = !$requiresProgramPayment;
$showFeeDetails = course_should_show_fee_details($course);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = normalize_whatsapp_number(trim($_POST['phone'] ?? ''));
    $studentBackground = trim($_POST['student_background'] ?? '');

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $phone === '') {
        flash('error', 'Please enter your name, email, and phone number.');
    } else {
        $userStmt = db()->prepare('SELECT id, phone FROM users WHERE email = ?');
        $userStmt->execute([$email]);
        $student = $userStmt->fetch();

        if ($student) {
            $userId = (int) $student['id'];
            $updateUser = db()->prepare('UPDATE users SET name = ?, phone = ? WHERE id = ?');
            $updateUser->execute([$name, $phone, $userId]);
        } else {
            $passwordHash = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
            $createUser = db()->prepare('INSERT INTO users (name, email, phone, password_hash) VALUES (?, ?, ?, ?)');
            $createUser->execute([$name, $email, $phone, $passwordHash]);
            $userId = (int) db()->lastInsertId();
        }

        $existing = db()->prepare('SELECT id FROM enrollments WHERE user_id = ? AND course_id = ?');
        $existing->execute([$userId, $courseId]);
        $enrollment = $existing->fetch();

        if ($enrollment) {
            $update = db()->prepare(
                'UPDATE enrollments
                 SET status = ?, student_background = ?, daily_reminders_enabled = ?
                 WHERE id = ?'
            );
            $enrollmentStatus = $isFreeProgram ? 'free_access' : 'payment_pending';
            $update->execute([$enrollmentStatus, $studentBackground, 0, (int) $enrollment['id']]);
            flash('success', $isFreeProgram ? 'Your free program enrollment has been updated. You can watch the videos from your dashboard.' : 'Your registration has been saved. Please complete the program payment to watch videos or join sessions.');
        } else {
            $insert = db()->prepare(
                'INSERT INTO enrollments (user_id, course_id, status, student_background, daily_reminders_enabled)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $enrollmentStatus = $isFreeProgram ? 'free_access' : 'payment_pending';
            $insert->execute([$userId, $courseId, $enrollmentStatus, $studentBackground, 0]);
            flash('success', $isFreeProgram ? 'Free program enrollment successful. You can watch the videos from your dashboard.' : 'Registration successful. Please complete the program payment to watch videos or join sessions.');
        }

        $enrolledUser = ['name' => $name, 'phone' => $phone];
        if (!send_enrollment_whatsapp($enrolledUser, $course)) {
            flash('error', $_SESSION['whatsapp_send_error'] ?? 'Enrollment saved, but WhatsApp confirmation could not be sent.');
        }

        if ($user && (int) $user['id'] === $userId) {
            redirect('dashboard.php');
        }
    }
}

$enrollmentVideoUrl = '';
$enrollmentVideo = (string) ($course['enrollment_video'] ?? 'promo');
if ($enrollmentVideo === 'promo') {
    $enrollmentVideoUrl = trim((string) ($course['promo_video_url'] ?? ''));
} elseif (ctype_digit($enrollmentVideo)) {
    ensure_course_structure_tables();
    $previewQuery = db()->prepare("SELECT file_url FROM materials WHERE id = ? AND course_id = ? AND material_type = 'video'");
    $previewQuery->execute([(int) $enrollmentVideo, $courseId]);
    $enrollmentVideoUrl = trim((string) $previewQuery->fetchColumn());
}

$title = $isFreeProgram ? 'Free Program Enrollment | Elldy Academy' : 'Program Enrollment | Elldy Academy';
require __DIR__ . '/includes/header.php';
?>
<section class="enrollment-heading">
    <a href="<?= e(program_url($course)) ?>">Back to program details</a>
    <p class="eyebrow">Elldy Academy enrollment</p>
    <h1>Start your learning journey</h1>
    <p>Review your program and fill in your details to enroll.</p>
    <a class="button primary enrollment-jump" href="#enrollment-name">Enroll Now</a>
</section>
<section class="enroll-layout">
    <form method="post" class="form-card enrollment-form" id="enrollment-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="course_id" value="<?= (int) $course['id'] ?>">
        <p class="eyebrow">No login required</p>
        <h2>Enroll in this program</h2>
        <p class="enrollment-program-name"><?= e($course['title']) ?></p>
        <p><?= $isFreeProgram ? 'Enter your contact details to get free program access.' : 'Enter your contact details to register. Learning access unlocks after payment.' ?></p>

        <fieldset>
            <legend>Your contact details</legend>
            <label>Full name
                <input id="enrollment-name" autocomplete="name" name="name" value="<?= e($_POST['name'] ?? $user['name'] ?? '') ?>" placeholder="Enter full name" required>
            </label>
            <label>Email address
                <input autocomplete="email" type="email" name="email" value="<?= e($_POST['email'] ?? $user['email'] ?? '') ?>" placeholder="name@example.com" required>
            </label>
            <label>Phone number
                <input type="tel" autocomplete="tel" name="phone" value="<?= e($_POST['phone'] ?? $user['phone'] ?? '') ?>" placeholder="Mobile or WhatsApp number" required>
            </label>
        </fieldset>

        <details class="enrollment-optional">
            <summary>Add your background <span>(optional)</span></summary>
            <label>Current background (optional)
                <textarea name="student_background" rows="3" placeholder="Example: college learner, working professional, business owner, beginner"><?= e($_POST['student_background'] ?? '') ?></textarea>
            </label>
        </details>
        <button class="button primary enrollment-submit" type="submit"><?= $isFreeProgram ? 'Enroll Now ? Free' : 'Enroll Now' ?></button>
        <p class="enrollment-next"><?= $isFreeProgram ? 'Next: log in to your dashboard to start learning.' : 'Next: log in to your dashboard and complete payment to unlock learning.' ?></p>
    </form>
    <aside class="enroll-intro">
        <p class="eyebrow"><?= $isFreeProgram ? 'Free program' : 'Paid program' ?></p>
        <h2><?= e($course['title']) ?></h2>
        <p><?= e($course['short_description'] ?: 'Build practical skills with Elldy Academy.') ?></p>
        <?php if ($enrollmentVideoUrl !== ''): ?>
            <div class="enrollment-preview">
                <h3>Preview your program</h3>
                <div class="video-frame promo-video-frame">
                    <?php if (should_use_native_video_player($enrollmentVideoUrl)): ?>
                        <video controls playsinline preload="metadata" src="<?= e(playback_video_url($enrollmentVideoUrl)) ?>"></video>
                    <?php else: ?>
                        <iframe title="Program preview" src="<?= e(video_embed_url($enrollmentVideoUrl)) ?>" allow="fullscreen; picture-in-picture" allowfullscreen loading="lazy"></iframe>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
        <div class="stats-row">
            <span><strong>Duration</strong><?= e($course['duration']) ?></span>
            <?php if ($showFeeDetails): ?>
                <span><strong>Program fee</strong><?= public_price_html($course, 'program') ?></span>
            <?php endif; ?>
            <?php if (!$showFeeDetails): ?>
                <span><strong>Access</strong>Enrollment available</span>
            <?php elseif ($isFreeProgram): ?>
                <span><strong>Access</strong>Entire program free</span>
            <?php else: ?>
                <span><strong>Access</strong>Payment required</span>
            <?php endif; ?>
        </div>

        <?php if (!empty($course['learning_plan']) || !empty($course['completion_benefits'])): ?>
            <div class="registration-preview">
                <?php if (!empty($course['learning_plan'])): ?>
                    <div>
                        <strong>What you will learn</strong>
                        <?= detail_points($course['learning_plan']) ?>
                    </div>
                <?php endif; ?>
                <?php if (!empty($course['completion_benefits'])): ?>
                    <div>
                        <strong>What you get after completion</strong>
                        <?= detail_points($course['completion_benefits']) ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($course['expert_name']) || !empty($course['expert_bio'])): ?>
            <div class="expert-card compact">
                <?php if (!empty($course['expert_photo'])): ?>
                    <img src="<?= e($course['expert_photo']) ?>" alt="<?= e($course['expert_name'] ?: 'Elldy Expert') ?>">
                <?php endif; ?>
                <div>
                    <p class="eyebrow">Elldy Expert</p>
                    <h2><?= e($course['expert_name'] ?: 'Expert details') ?></h2>
                    <?php if (!empty($course['expert_title'])): ?>
                        <strong><?= e($course['expert_title']) ?></strong>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </aside>


</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

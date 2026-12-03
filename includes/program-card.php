<?php
$showFeeDetails = course_should_show_fee_details($course);
$isFreeProgram = !course_requires_payment($course);
$isLiveProgram = ($course['delivery_type'] ?? 'video') === 'live_session';
?>
<article class="course-card academy-program" data-program-card data-format="<?= $isLiveProgram ? 'live' : 'video' ?>" data-search="<?= e(strtolower($course['title'] . ' ' . $course['short_description'])) ?>">
    <div class="program-art <?= $isLiveProgram ? 'program-art-live' : '' ?>" aria-hidden="true"><span class="program-art-label"><?= $isLiveProgram ? 'LIVE LEARNING' : 'DATA &middot; INSIGHT &middot; IMPACT' ?></span><div class="program-art-graphic"><i></i><i></i><i></i><i></i><i></i></div><span class="program-art-mark">elldy / academy</span></div>
    <div class="program-card-content"><div class="course-topline"><span><?= $isLiveProgram ? 'Live sessions' : 'Video learning' ?></span><span><?= e($course['duration']) ?></span></div>
    <h3><a href="<?= e(program_url($course)) ?>"><?= e($course['title']) ?></a></h3><p><?= e($course['short_description']) ?></p>
    <div class="program-card-footer">
        <div class="program-card-pricing">
            <span class="program-plan <?= $isFreeProgram ? 'is-free' : 'is-paid' ?>"><?= $isFreeProgram ? 'Free program' : 'Paid program' ?></span>
            <div class="program-card-price">
                <?php if (!$showFeeDetails): ?>
                    <strong>Explore enrollment</strong>
                <?php elseif ($isFreeProgram): ?>
                    <strong>Free access</strong>
                <?php else: ?>
                    <?= public_price_html($course, 'program') ?>
                <?php endif; ?>
            </div>
            <span class="program-price-note"><?= !$showFeeDetails ? 'See program details' : ($isFreeProgram ? 'No program fee' : 'Program enrollment fee') ?></span>
        </div>
        <a class="button secondary" href="<?= e(program_url($course)) ?>" aria-label="<?= e('View program: ' . $course['title']) ?>">View program</a>
        <a class="button primary" href="<?= e(public_url('enroll.php?course_id=' . (int) $course['id'])) ?>" aria-label="<?= e('Enroll in ' . $course['title']) ?>">Enroll Now</a>
    </div>
    </div>
</article>

<?php if ($publicVideoUrl !== ''): ?>
    <div class="public-program-preview">
        <div class="video-frame promo-video-frame">
            <?php if (should_use_native_video_player($publicVideoUrl)): ?>
                <video controls playsinline preload="metadata" aria-label="Program preview" src="<?= e(playback_video_url($publicVideoUrl)) ?>"></video>
            <?php else: ?>
                <iframe title="Program preview" src="<?= e(video_embed_url($publicVideoUrl)) ?>" allow="fullscreen; picture-in-picture" allowfullscreen></iframe>
            <?php endif; ?>
        </div>
        <p>Program preview <span>Get to know what you will learn</span></p>
    </div>
<?php endif; ?>

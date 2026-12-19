<?php
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/helpers.php';
require_once __DIR__ . '/../../../includes/settings.php';
require_login();

$settingKeys = [
    'site_name', 'site_tagline', 'site_footer_blurb',
    'contact_email', 'contact_phone1', 'contact_phone2', 'contact_address', 'contact_city',
    'availability_text', 'availability_sub',
    'social_linkedin', 'social_github', 'social_x', 'social_youtube',
    'social_facebook', 'social_instagram', 'social_whatsapp',
    'about_name', 'about_title', 'about_education', 'about_experience', 'about_remote', 'about_avatar',
    'about_bio_1', 'about_bio_2', 'about_bio_3', 'about_bio_4',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($settingKeys as $key) {
        $val = trim($_POST[$key] ?? '');
        save_setting($key, $val);
    }
    refresh_settings();
    flash('success', 'Settings saved.');
    header('Location: ' . ADMIN_URL . '/settings/index.php');
    exit;
}

$page_title = 'Site Settings';
require_once __DIR__ . '/../layout.php';
layout_head($page_title);
?>
<div class="topbar">
  <div class="topbar-title">Site Settings</div>
</div>

<div class="content">
  <?php render_flash(); ?>

  <form method="POST">
    <div class="card">
      <div class="card-header"><div class="card-title">Site Identity</div></div>
      <div class="card-body">
        <div class="form-row">
          <div class="fg">
            <label class="fl">Site Name</label>
            <?= render_field('site_name') ?>
          </div>
          <div class="fg">
            <label class="fl">Tagline</label>
            <?= render_field('site_tagline') ?>
          </div>
        </div>
        <div class="fg">
          <label class="fl">Footer Blurb</label>
          <?= render_field('site_footer_blurb', 'textarea') ?>
        </div>
      </div>
    </div>

    <div class="card" style="margin-top:1.25rem;">
      <div class="card-header"><div class="card-title">Contact</div></div>
      <div class="card-body">
        <div class="form-row">
          <div class="fg">
            <label class="fl">Email</label>
            <?= render_field('contact_email') ?>
          </div>
          <div class="fg">
            <label class="fl">Phone 1</label>
            <?= render_field('contact_phone1') ?>
          </div>
        </div>
        <div class="form-row">
          <div class="fg">
            <label class="fl">Phone 2</label>
            <?= render_field('contact_phone2') ?>
          </div>
          <div class="fg">
            <label class="fl">City</label>
            <?= render_field('contact_city') ?>
          </div>
        </div>
        <div class="fg">
          <label class="fl">Address</label>
          <?= render_field('contact_address', 'textarea') ?>
        </div>
      </div>
    </div>

    <div class="card" style="margin-top:1.25rem;">
      <div class="card-header"><div class="card-title">Availability</div></div>
      <div class="card-body">
        <div class="form-row">
          <div class="fg">
            <label class="fl">Availability Text</label>
            <?= render_field('availability_text') ?>
          </div>
          <div class="fg">
            <label class="fl">Availability Subtext</label>
            <?= render_field('availability_sub') ?>
          </div>
        </div>
      </div>
    </div>

    <div class="card" style="margin-top:1.25rem;">
      <div class="card-header"><div class="card-title">Social Links</div></div>
      <div class="card-body">
        <div class="form-row">
          <div class="fg">
            <label class="fl">LinkedIn</label>
            <?= render_field('social_linkedin') ?>
          </div>
          <div class="fg">
            <label class="fl">GitHub</label>
            <?= render_field('social_github') ?>
          </div>
        </div>
        <div class="form-row">
          <div class="fg">
            <label class="fl">X (Twitter)</label>
            <?= render_field('social_x') ?>
          </div>
          <div class="fg">
            <label class="fl">YouTube</label>
            <?= render_field('social_youtube') ?>
          </div>
        </div>
        <div class="form-row">
          <div class="fg">
            <label class="fl">Facebook</label>
            <?= render_field('social_facebook') ?>
          </div>
          <div class="fg">
            <label class="fl">Instagram</label>
            <?= render_field('social_instagram') ?>
          </div>
        </div>
        <div class="fg">
          <label class="fl">WhatsApp</label>
          <?= render_field('social_whatsapp') ?>
          <div class="form-hint">Leave a field blank to hide it from the site.</div>
        </div>
      </div>
    </div>

    <div class="card" style="margin-top:1.25rem;">
      <div class="card-header"><div class="card-title">About Section</div></div>
      <div class="card-body">
        <div class="form-row">
          <div class="fg">
            <label class="fl">Name</label>
            <?= render_field('about_name') ?>
          </div>
          <div class="fg">
            <label class="fl">Title</label>
            <?= render_field('about_title') ?>
          </div>
        </div>
        <div class="form-row">
          <div class="fg">
            <label class="fl">Education</label>
            <?= render_field('about_education') ?>
          </div>
          <div class="fg">
            <label class="fl">Experience</label>
            <?= render_field('about_experience') ?>
          </div>
        </div>
        <div class="form-row">
          <div class="fg">
            <label class="fl">Remote</label>
            <?= render_field('about_remote') ?>
          </div>
          <div class="fg">
            <label class="fl">Avatar (URL)</label>
            <?= render_field('about_avatar') ?>
          </div>
        </div>
        <div class="fg">
          <label class="fl">Bio — Paragraph 1</label>
          <?= render_field('about_bio_1', 'textarea') ?>
        </div>
        <div class="fg">
          <label class="fl">Bio — Paragraph 2</label>
          <?= render_field('about_bio_2', 'textarea') ?>
        </div>
        <div class="fg">
          <label class="fl">Bio — Paragraph 3</label>
          <?= render_field('about_bio_3', 'textarea') ?>
        </div>
        <div class="fg">
          <label class="fl">Bio — Paragraph 4</label>
          <?= render_field('about_bio_4', 'textarea') ?>
        </div>
      </div>
    </div>

    <div style="margin-top:1.5rem;">
      <button type="submit" class="btn-submit">Save Settings</button>
    </div>
  </form>
</div>

<?php layout_foot(); ?>

<?php
// Detect active page for nav highlighting
require_once __DIR__ . '/../../config.php';
$current = basename( $_SERVER[ 'PHP_SELF' ] );
?>
<nav class = 'nav'>
<div class = 'nav-bar'>

<a href = '/' class = 'nav-logo'>
<div class = 'logo-mark'>AO</div>
Ahmed Olusesi
</a>

<ul class = 'nav-links'>
<li>
<a href = '/'

class = "<?php echo $current === 'index.php' ? 'active' : ''; ?>">
Home
</a>
</li>
<li>
<a href = '/about'

class = "<?php echo $current === 'about.php' ? 'active' : ''; ?>">
About
</a>
</li>
<li>
<a href = '/portfolio'

class = "<?php echo $current === 'portfolio.php' ? 'active' : ''; ?>">
Portfolio
</a>
</li>
<li>
<a href = '<?= SITE_URL ?>/blog'
class = "<?php echo $current === 'blog.php' ? 'active' : ''; ?>">
Blog
</a>
</li>
<li>
<a href = '/contact'

class = "nav-cta <?php echo $current === 'contact.php' ? 'active' : ''; ?>">
Hire Me
</a>
</li>
</ul>

<button class = 'nav-mobile-btn' aria-label = 'Toggle menu'>
<span></span><span></span><span></span>
</button>

</div>
</nav>
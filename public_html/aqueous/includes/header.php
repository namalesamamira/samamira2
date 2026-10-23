<header class="fixed top-0 left-0 right-0 z-50 bg-brand-dark/40 backdrop-blur-md border-b border-zinc-200" id="top">
    <div class="max-w-7xl mx-auto px-6 py-4 flex justify-between items-center">
        <div class="text-2xl font-black tracking-widest text-transparent bg-clip-text bg-gradient-to-r from-brand-gold via-amber-200 to-white">
            <?php $is_homepage = basename($_SERVER['PHP_SELF']) === 'index.php'; ?>
            <a href="<?php echo $is_homepage ? '#top' : 'index.php#top'; ?>" class="inline-flex items-center gap-3" <?php echo $is_homepage ? 'onclick="window.scrollTo({top: 0, behavior: \'smooth\'});"' : ''; ?>>
                <img src="img/logo.png" alt="Aqueous" style="height:30px; width:auto">
            </a>
        </div>
        <div class="menuwrapper <?php echo (!empty($hide_header_nav) ? 'hidden' : ''); ?>">
            <nav aria-label="Primary Navigation">
                <a href="<?php echo $is_homepage ? '' : 'index.php'; ?>#services">Bar Services</a>
                <a href="catering.php">Catering</a>
                <a href="the-basics.php">The Basics</a>
                <a href="event-management.php">Full Service Event Management</a>
                <a href="<?php echo $is_homepage ? '' : 'index.php'; ?>#quote">Contact Us</a>
            </nav>
        </div>
    </div>
</header>

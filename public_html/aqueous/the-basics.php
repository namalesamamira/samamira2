<!doctype html>
<html lang="en" class="scroll-smooth">
<?php
$site_name = "Aqueous";
$url = "https://aqueous.mobi/the-basics.php";
$title = "The Basics - Event Rentals in Kenya | Aqueous";
$description = "The Basics is Aqueous' event rental solution, supplying glassware, ice, furniture, chafing dishes, mobile bars and more.";
$image = "img/basic_bg.jpeg";
$hide_contact_section = true;
$hide_quote2_section = true;

include "includes/head.php";
?>
<body class="bg-brand-dark text-zinc-800 font-sans selection:bg-brand-gold selection:text-black">
    <?php include "includes/header.php"; ?>

    <section class="relative overflow-hidden pt-36 pb-24 px-6">
        <div class="parallax-bg absolute bg-cover bg-center bg-no-repeat will-change-transform" aria-hidden="true" style="inset: -60px 0; background-image: url('img/basic_bg.jpeg');"></div>
        <div class="relative z-10 max-w-5xl mx-auto rounded-3xl border border-zinc-200 bg-brand-card/60 backdrop-blur-md p-8 md:p-12">
            <p class="text-brand-gold uppercase tracking-widest text-xs font-bold mb-3">The Basics</p>
            <h2 class="text-3xl md:text-5xl font-extrabold font-serif mb-6">
                The Basics is your event rentals and event accessories solution
            </h2>
            <p class="text-lg text-zinc-600 leading-relaxed mb-4">
                We supply the small things you can&#39;t do without at your event — and some big things too. From
glassware and ice to furniture, chafing dishes, and mobile bars, The Basics has you covered.
Choose what you need and let us help you complete your event setup.
            </p>

            <div class="mt-10 border-t border-zinc-200 pt-8 flex flex-col sm:flex-row gap-4">
                <a href="img/The Basics Brochure.pdf" download class="inline-block bg-zinc-200 hover:bg-zinc-300 text-amber-600 border border-zinc-300 px-8 py-4 rounded-xl font-extrabold text-base transition shadow-xl">
                    Download Brochure
                </a>
                <a href="quote.php" class="inline-block bg-brand-gold hover:bg-amber-400 text-brand-dark px-8 py-4 rounded-xl font-extrabold text-base transition shadow-xl shadow-sky-500/20 hover:shadow-amber-500/20">
                    Share your vision, receive a quote 
                </a>
            </div>
        </div>
    </section>

    <?php include "includes/footer.php"; ?>
</body>
</html>

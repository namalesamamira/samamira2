<!doctype html>
<html lang="en" class="scroll-smooth">
<?php
$site_name = "Aqueous";
$url = "https://aqueous.mobi/event-management.php";
$title = "Full Service Event Management in Kenya | Aqueous";
$description = "Aqueous provides full-service, end to end event management in Kenya for weddings, private parties, conferences and corporate events.";
$image = "img/grill.png";
$hide_contact_section = true;
$hide_quote2_section = true;

include "includes/head.php";
?>
<body class="bg-brand-dark text-zinc-800 font-sans selection:bg-brand-gold selection:text-black">
    <?php include "includes/header.php"; ?>

    <section class="relative pt-36 pb-16 px-6 overflow-hidden border-b border-zinc-200">
        <div class="absolute inset-0 bg-gradient-to-b from-zinc-100 to-brand-dark"></div>
        <div class="absolute top-1/3 left-1/2 -translate-x-1/2 w-[520px] h-[520px] bg-brand-gold/10 blur-[140px] rounded-full pointer-events-none"></div>
        <div class="max-w-5xl mx-auto relative z-10 text-center">
            <p class="text-brand-gold uppercase tracking-[0.24em] text-xs font-bold mb-4">Full Service</p>
            <h1 class="text-4xl md:text-6xl font-black font-serif mb-5">Event Management</h1>
            <p class="text-zinc-600 max-w-3xl mx-auto text-base md:text-lg">We chaperone every detail so that you can enjoy your event.</p>
        </div>
    </section>

    <section class="py-16 px-6 max-w-5xl mx-auto">
        <div class="rounded-3xl border border-zinc-200 bg-brand-card p-8 md:p-12">
            <h2 class="text-3xl md:text-5xl font-extrabold font-serif mb-6">
                This service is designed for busy professionals and international firms who need one point of contact to bring their full event, conference or celebration to life.
            </h2>
            <p class="text-lg text-zinc-600 leading-relaxed mb-4">
                Aqueous has relationships with the best in the business in logistics, audio visual, security & hotels. To top it all off, we carefully navigate service delivery in African cities and small towns so that you don’t have to.
            </p>
            <p class="text-lg text-zinc-600 leading-relaxed mb-4">
                If you are hosting an intricate / nuanced event, email brian@aqueous.mobi to book an online meeting to discuss your event flow and requirements.
            </p>
            <p class="text-lg text-zinc-600 leading-relaxed mb-4">
                When the pressure of managing a full event clashes with your work schedule, we step in to guide, plan and execute.
            </p>

            <div class="mt-10 border-t border-zinc-200 pt-8 flex flex-col sm:flex-row gap-4">
                <a href="quote.php" class="inline-block bg-brand-gold hover:bg-amber-400 text-brand-dark px-8 py-4 rounded-xl font-extrabold text-base transition shadow-xl shadow-sky-500/20 hover:shadow-amber-500/20">Tell Us About Your Event</a>
            </div>
        </div>
    </section>

    <?php include "includes/footer.php"; ?>
</body>
</html>

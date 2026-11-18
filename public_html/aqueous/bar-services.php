<!doctype html>
<html lang="en" class="scroll-smooth">
<?php
$site_name = "Aqueous";
$url = "https://aqueous.mobi/bar-services.php";
$title = "Mobile Bar Services in Kenya | Aqueous";
$description = "Custom mobile bars stocked with premium beverages, expert mixologists, and bespoke drink menus designed for your crowd.";
$image = "img/grill.png";

include "includes/head.php";
?>
<body class="bg-brand-dark text-zinc-800 font-sans selection:bg-brand-gold selection:text-black">
    <?php include "includes/header.php";?>

    <section id="gallery" class="relative pt-36 pb-24 px-6 scroll-mt-28">
        <div class="absolute inset-0 bg-cover bg-center bg-no-repeat" style="background-image: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('img/mixologist.jpg');"></div>

        <div class="relative z-10 max-w-7xl mx-auto">
            <div class="text-center mb-16">
                <p class="text-brand-gold uppercase tracking-widest text-xs font-bold mb-3">Bar Services</p>
                <h1 class="text-3xl md:text-5xl font-extrabold mb-4 font-serif text-white">World Class Mobile Mixology</h1>
                <p class="text-zinc-200 max-w-2xl mx-auto">
                    Custom mobile bars stocked with premium beverages, expert mixologists, and bespoke drink menus designed for your crowd.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-16">
                <div class="group rounded-3xl overflow-hidden border border-zinc-200 bg-brand-card aspect-[4/5] min-h-[200px] relative">
                    <div class="absolute inset-0 bg-cover bg-center" style="background-image: url('img/Private Parties - Bar Services pic.jpg');"></div>
                    <div class="absolute inset-0 bg-gradient-to-t from-white via-white/40 to-transparent"></div>
                    <div class="relative p-8 z-10 flex h-full items-end">
                        <div class="w-full min-h-[130px] pt-2">
                            <h3 class="text-2xl font-bold text-zinc-800 mt-1">Private Parties</h3>
                            <p class="text-zinc-800 mt-2 font-light">
                                When you are celebrating milestone events, a smooth beverage service is key. Let us know what the occasion is and we'll create the beverage journey with you.
                            </p>
                        </div>
                    </div>
                </div>
                <div class="group rounded-3xl overflow-hidden border border-zinc-200 bg-brand-card aspect-[4/5] min-h-[200px] relative">
                    <div class="absolute inset-0 bg-cover bg-center" style="background-image: url('img/Corporate - Bar Services.jpg');"></div>
                    <div class="absolute inset-0 bg-gradient-to-t from-white via-white/40 to-transparent"></div>
                    <div class="relative p-8 z-10 flex h-full items-end">
                        <div class="w-full min-h-[130px] pt-2">
                            <h3 class="text-2xl font-bold text-zinc-800 mt-1">Corporate Entertainment</h3>
                            <p class="text-zinc-800 mt-2 font-light">
                                Celebrating your clients or your team and having a great drinks program for them is key. Let us know your budget and your vision, we will create the perfect appreciation event for you.
                            </p>
                        </div>
                    </div>
                </div>
                <div class="group rounded-3xl overflow-hidden border border-zinc-200 bg-brand-card aspect-[4/5] min-h-[200px] relative">
                    <div class="absolute inset-0 bg-cover bg-center" style="background-image: url('img/Weddings - Bar Services pic.jpg');"></div>
                    <div class="absolute inset-0 bg-gradient-to-t from-white via-white/40 to-transparent"></div>
                    <div class="relative p-8 z-10 flex h-full items-end">
                        <div class="w-full min-h-[130px] pt-2">
                            <h3 class="text-2xl font-bold text-zinc-800 mt-1">Weddings</h3>
                            <p class="text-zinc-800 mt-2 font-light">
                                From welcome drinks &ndash; the cocktail reception &ndash; beverages during meal service &ndash; late night partying, Aqueous has several years of experience in managing the layers a wedding bar. Share your dream experience and let us co-curate your special day(s) with you.
                            </p>
                        </div>
                    </div>
                </div>
                <div class="group rounded-3xl overflow-hidden border border-zinc-200 bg-brand-card aspect-[4/5] min-h-[200px] relative">
                    <div class="absolute inset-0 bg-cover bg-center" style="background-image: url('img/Concerts - Bar Pic.jpg');"></div>
                    <div class="absolute inset-0 bg-gradient-to-t from-white via-white/40 to-transparent"></div>
                    <div class="relative p-8 z-10 flex h-full items-end">
                        <div class="w-full min-h-[130px] pt-2">
                            <h3 class="text-2xl font-bold text-zinc-800 mt-1">Concerts</h3>
                            <p class="text-zinc-800 mt-2 font-light">
                                Aqueous is best suited to work your VIP / VVIP section. Your guests have paid a premium &ndash; they will need the delivery to go with it. You will enjoy this service best when your partner brand covers our service fees which include creating a bespoke experience using their products.
                            </p>
                        </div>
                    </div>
                </div>
                <div class="group rounded-3xl overflow-hidden border border-zinc-200 bg-brand-card aspect-[4/5] min-h-[200px] relative">
                    <div class="absolute inset-0 bg-cover bg-center" style="background-image: url('img/Just drinks pic.jpg');"></div>
                    <div class="absolute inset-0 bg-gradient-to-t from-white via-white/40 to-transparent"></div>
                    <div class="relative p-8 z-10 flex h-full items-end">
                        <div class="w-full min-h-[130px] pt-2">
                            <h3 class="text-2xl font-bold text-zinc-800 mt-1">Just Drinks</h3>
                            <p class="text-zinc-800 mt-2 font-light mb-5">
                                When your event requires just drinks, ice &amp; glasses. We would be delighted to deliver for you.
                            </p>
                            <a href="quote.php" class="inline-block bg-brand-gold hover:bg-amber-400 text-brand-dark px-8 py-4 rounded-xl font-extrabold text-base transition shadow-xl shadow-sky-500/20 hover:shadow-amber-500/20">
                                Share your event details
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php include "includes/footer.php";?>
</body>
</html>

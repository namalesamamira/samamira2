<!doctype html>
<html lang="en" class="scroll-smooth">
<?php
$site_name = "Aqueous";
$url = "https://aqueous.mobi/catering.php";
$title = "Catering Services in Kenya | Aqueous";
$description = "Aqueous offers a healthy range of catering styles suited to corporate events, private parties & weddings in Kenya.";
$image = "img/grill.png";

include "includes/head.php";
?>
<body class="bg-brand-dark text-zinc-800 font-sans selection:bg-brand-gold selection:text-black">
    <?php include "includes/header.php";?>

    <section id="gallery" class="pt-36 pb-24 px-6 max-w-7xl mx-auto scroll-mt-28">
        <div class="text-center mb-16">
            <p class="text-brand-gold uppercase tracking-widest text-xs font-bold mb-3">Catering</p>
            <h1 class="text-3xl md:text-5xl font-extrabold mb-4 font-serif">Craft Cocktails &amp; Gourmet Bites</h1>
            <p class="text-zinc-500 max-w-xl mx-auto">
                Aqueous offers a healthy range of cuisines styles that are suited to corporate events, private parties & weddings. Choose between:
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <div class="group rounded-3xl overflow-hidden border border-zinc-200 bg-brand-card aspect-[4/5] min-h-[200px] relative">
                <div class="absolute inset-0 bg-cover bg-center" style="background-image: url('img/Canapes Pic.jpg');"></div>
                <div class="absolute inset-0 bg-gradient-to-t from-white via-white/40 to-transparent"></div>
                <div class="relative p-8 z-10 flex h-full items-end">
                    <div class="w-full min-h-[130px] pt-2">
                        <h3 class="text-2xl font-bold text-zinc-800 mt-1">Canapes</h3>
                        <p class="text-zinc-800 mt-2 font-light">Perfect for corporate cocktail parties and social meetups over a light bite and drinks.</p>
                    </div>
                </div>
            </div>

            <div class="group rounded-3xl overflow-hidden border border-zinc-200 bg-brand-card aspect-[4/5] min-h-[200px] relative">
                <div class="absolute inset-0 bg-cover bg-center" style="background-image: url('img/Wok u Like Pic 1.jpg');"></div>
                <div class="absolute inset-0 bg-gradient-to-t from-white via-white/40 to-transparent"></div>
                <div class="relative p-8 z-10 flex h-full items-end">
                    <div class="w-full min-h-[130px] pt-2">
                        <h3 class="text-2xl font-bold text-zinc-800 mt-1">Wok u' Like</h3>
                        <p class="text-zinc-800 mt-2 font-light">Gourmet Oriental Cuisine cooked on a live station. Designed for the late night food option at weddings,
currently enjoyed as a feature station in all types of events.
</p>
                    </div>
                </div>
            </div>

            <div class="group rounded-3xl overflow-hidden border border-zinc-200 bg-brand-card aspect-[4/5] min-h-[200px] relative">
                <div class="absolute inset-0 bg-cover bg-center" style="background-image: url('img/Tikka Pic.jpg');"></div>
                <div class="absolute inset-0 bg-gradient-to-t from-white via-white/40 to-transparent"></div>
                <div class="relative p-8 z-10 flex h-full items-end">
                    <div class="w-full min-h-[130px] pt-2">
                        <h3 class="text-2xl font-bold text-zinc-800 mt-1">BBQ</h3>
                        <p class="text-zinc-800 mt-2 font-light">The perfect option for an afternoon get together with your key players</p>
                    </div>
                </div>
            </div>

            <div class="group rounded-3xl overflow-hidden border border-zinc-200 bg-brand-card aspect-[4/5] min-h-[200px] relative">
                <div class="absolute inset-0 bg-cover bg-center" style="background-image: url('img/taco.jpg');"></div>
                <div class="absolute inset-0 bg-gradient-to-t from-white via-white/40 to-transparent"></div>
                <div class="relative p-8 z-10 flex h-full items-end">
                    <div class="w-full min-h-[130px] pt-2">
                        <h3 class="text-2xl font-bold text-zinc-800 mt-1">Tacos</h3>
                        <p class="text-zinc-800 mt-2 font-light">Mexican street food with an African touch. <br> This service became so popular we had to design an identity for it</p>
                    </div>
                </div>
            </div>

            <div class="group rounded-3xl overflow-hidden border border-zinc-200 bg-brand-card aspect-[4/5] min-h-[200px] relative">
                <div class="absolute inset-0 bg-cover bg-center" style="background-image: url('img/Just drinks pic.jpg');"></div>
                <div class="absolute inset-0 bg-gradient-to-t from-white via-white/40 to-transparent"></div>
                <div class="relative p-8 z-10 flex h-full items-end">
                    <div class="w-full min-h-[130px] pt-2">
                        <h3 class="text-2xl font-bold text-zinc-800 mt-1">Just Drinks</h3>
                        <p class="text-zinc-800 mt-2 font-light">When the event requires just liquid and some ice, we can deliver for you.
</p>
                    </div>
                </div>
            </div>

            <div class="group rounded-3xl overflow-hidden border border-zinc-200 bg-brand-card aspect-[4/5] min-h-[200px] relative">
                <div class="absolute inset-0 bg-cover bg-center" style="background-image: url('img/Shawarma Pic 1.jpg');"></div>
                <div class="absolute inset-0 bg-gradient-to-t from-white via-white/40 to-transparent"></div>
                <div class="relative p-8 z-10 flex h-full items-end">
                    <div class="w-full min-h-[130px] pt-2">
                        <h3 class="text-2xl font-bold text-zinc-800 mt-1">Shawarma Service</h3>
                        <p class="text-zinc-800 mt-2 font-light">Undefeated. Simple &amp; tasty, perfect for kids parties, late night dining &amp; general appeasement</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php include "includes/footer.php";?>
</body>
</html>

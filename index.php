<?php
require __DIR__ . '/config/config.php';
require __DIR__ . '/includes/functions.php';

$pageTitle = 'Discover the Blue';

// Check customer login
$isLoggedIn = isset($_SESSION['user_id']);

$user = null;

if ($isLoggedIn) {
    $stmt = $pdo->prepare("
        SELECT id, username, first_name, last_name, email, phone
        FROM users
        WHERE id = ? AND is_active = 1
        LIMIT 1
    ");

    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user) {
        unset($_SESSION['user_id']);
        $isLoggedIn = false;
    }
}

// Booking form must require login
$bookingUrl = $isLoggedIn
    ? url('booking/book.php')
    : url('account/login.php');

// Load header
require __DIR__ . '/includes/header.php';
?>

<header class="hero">
    <div class="hero-shade"></div>

    <div class="container hero-content">

        <span class="eyebrow">
            SRI LANKA • OCEAN & RIVER EXPERIENCES
        </span>

        <h1>
            Find your next<br>
            <em>great adventure.</em>
        </h1>

        <p>
            Meet giants of the ocean, cast a line into the deep blue,
            or explore the calm beauty of the river.
        </p>

        <a class="btn btn-accent btn-lg" href="#booking">
            Plan your adventure →
        </a>

    </div>

    <div class="hero-bottom">
        <span>WHALE WATCHING</span>
        <span>FISHING</span>
        <span>RIVER SAFARI</span>
    </div>
</header>


<!-- BOOKING SECTION -->

<section class="booking-wrap" id="booking">

    <div class="container">

        <div class="booking-panel">

            <div class="booking-heading">

                <span class="eyebrow dark-eyebrow">
                    RESERVE YOUR EXPERIENCE
                </span>

                <h2>Book your adventure</h2>

                <?php if ($isLoggedIn): ?>

                    <p>
                        Welcome,
                        <?= e($user['first_name']) ?>!
                        Choose your activity and travel date.
                    </p>

                <?php else: ?>

                    <p>
                        Please log in to book your adventure.
                    </p>

                <?php endif; ?>

            </div>


            <?php if (!$isLoggedIn): ?>

                <div class="alert alert-info">
                    You must have an account to book an activity.

                    <a href="<?= e(url('account/login.php')) ?>">
                        Login here
                    </a>

                    or

                    <a href="<?= e(url('account/register.php')) ?>">
                        Create an account
                    </a>.
                </div>

            <?php endif; ?>


            <form
                action="<?= e($bookingUrl) ?>"
                method="post"
                id="bookingForm"
                class="row g-3 align-items-end"
            >

             <input type="hidden" name="csrf"
           value="<?= e(csrf_token()) ?>">


                <div class="col-lg-3 col-md-6">

                    <label class="form-label" for="tour">
                        Choose experience
                    </label>

                    <select
                        class="form-select form-select-lg"
                        name="tour"
                        id="tour"
                        required
                        <?= !$isLoggedIn ? 'disabled' : '' ?>
                    >

                        <option value="">Select a tour</option>

                        <option value="whale_watching">
                            Whale Watching
                        </option>

                        <option value="fishing">
                            Fishing Trips
                        </option>

                        <option value="river_safari">
                            River Safari
                        </option>

                    </select>

                </div>


                <div class="col-lg-3 col-md-6">

                    <label class="form-label" for="date">
                        Travel date
                    </label>

                    <input
                        class="form-control form-control-lg"
                        type="date"
                        name="date"
                        id="date"
                        min="<?= date('Y-m-d') ?>"
                        required
                        <?= !$isLoggedIn ? 'disabled' : '' ?>
                    >

                </div>


                <div class="col-lg-2 col-md-6">

                    <label class="form-label" for="people">
                        People
                    </label>

                    <input
                        class="form-control form-control-lg"
                        type="number"
                        name="people"
                        id="people"
                        min="1"
                        max="20"
                        value="2"
                        required
                        <?= !$isLoggedIn ? 'disabled' : '' ?>
                    >

                </div>


                <div class="col-lg-4 col-md-6">

                    <div
                        class="availability"
                        id="availability"
                        aria-live="polite"
                    >
                        Select a tour and date to check availability.
                    </div>

                    <button
                        class="btn btn-accent btn-lg w-100 mt-2"
                        type="submit"
                        <?= !$isLoggedIn ? 'disabled' : '' ?>
                    >
                        Continue booking →
                    </button>

                </div>

            </form>


            <p class="small text-secondary mt-3 mb-0">
                Maximum capacity: 20 people per activity per date.
            </p>

        </div>

    </div>

</section>


<!-- EXPERIENCES SECTION -->

<section class="section-pad" id="experiences">

    <div class="container">

        <div class="section-top">

            <div>

                <span class="eyebrow dark-eyebrow">
                    CHOOSE YOUR EXPERIENCE
                </span>

                <h2>
                    Adventure looks different<br>
                    from every angle.
                </h2>

            </div>

            <p>
                Whether you love the open ocean or quiet waterways,
                there is a trip waiting for you.
            </p>

        </div>


        <div class="row g-4">

            <div class="col-lg-4">

                <article class="tour-card">

                    <img
                        src="https://images.unsplash.com/photo-1568430462989-44163eb1752f?auto=format&fit=crop&w=1000&q=85"
                        alt="Whale swimming in the ocean"
                    >

                    <div class="tour-card-body">

                        <span class="tour-number">01 / OCEAN</span>

                        <h3>Whale Watching</h3>

                        <p>
                            Head out onto the ocean for an unforgettable
                            wildlife experience.
                        </p>

                        <a
                            href="<?= e($bookingUrl) ?>"
                            class="text-link"
                        >
                            Book whale watching →
                        </a>

                    </div>

                </article>

            </div>


            <div class="col-lg-4">

                <article class="tour-card">

                    <img
                        src="https://images.unsplash.com/photo-1544551763-46a013bb70d5?auto=format&fit=crop&w=1000&q=85"
                        alt="Fishing boat on blue sea"
                    >

                    <div class="tour-card-body">

                        <span class="tour-number">02 / SEA</span>

                        <h3>Fishing Trips</h3>

                        <p>
                            Enjoy time on the water and experience fishing
                            in the beautiful sea.
                        </p>

                        <a
                            href="<?= e($bookingUrl) ?>"
                            class="text-link"
                        >
                            Book a fishing trip →
                        </a>

                    </div>

                </article>

            </div>


            <div class="col-lg-4">

                <article class="tour-card">

                    <img
                        src="https://images.unsplash.com/photo-1500530855697-b586d89ba3ee?auto=format&fit=crop&w=1000&q=85"
                        alt="Lush tropical river landscape"
                    >

                    <div class="tour-card-body">

                        <span class="tour-number">03 / RIVER</span>

                        <h3>River Safari</h3>

                        <p>
                            Discover mangroves, nature and peaceful
                            river scenery by boat.
                        </p>

                        <a
                            href="<?= e($bookingUrl) ?>"
                            class="text-link"
                        >
                            Book a river safari →
                        </a>

                    </div>

                </article>

            </div>

        </div>

    </div>

</section>


<!-- ABOUT SECTION -->

<section class="about-section" id="about">

    <div class="container">

        <div class="row align-items-center g-5">

            <div class="col-lg-6">

                <img
                    class="about-image"
                    src="https://images.unsplash.com/photo-1518837695005-2083093ee35b?auto=format&fit=crop&w=1200&q=85"
                    alt="Waves in the ocean"
                >

            </div>


            <div class="col-lg-6">

                <span class="eyebrow">THE EXPERIENCE</span>

                <h2>
                    Make memories<br>
                    that stay with you.
                </h2>

                <p>
                    We bring together ocean adventures and river experiences
                    in one simple place. Browse the trips, choose a date
                    and reserve your seats online.
                </p>

                <div class="stat-row">

                    <div>
                        <strong>20</strong>
                        <span>Seats per activity/date</span>
                    </div>

                    <div>
                        <strong>3</strong>
                        <span>Ways to explore</span>
                    </div>

                    <div>
                        <strong>1</strong>
                        <span>Easy booking system</span>
                    </div>

                </div>

                <a class="btn btn-light mt-4" href="#booking">
                    Find your trip →
                </a>

            </div>

        </div>

    </div>

</section>


<!-- FAQ SECTION -->

<section class="section-pad faq-section">

    <div class="container narrow">

        <span class="eyebrow dark-eyebrow">
            GOOD TO KNOW
        </span>

        <h2>Before you set sail</h2>


        <div class="accordion mt-4" id="faq">

            <div class="accordion-item">

                <h3 class="accordion-header">

                    <button
                        class="accordion-button"
                        type="button"
                        data-bs-toggle="collapse"
                        data-bs-target="#q1"
                    >
                        How many people can book per date?
                    </button>

                </h3>

                <div
                    id="q1"
                    class="accordion-collapse collapse show"
                    data-bs-parent="#faq"
                >

                    <div class="accordion-body">
                        Each activity has a maximum capacity of 20 people
                        for each date.
                    </div>

                </div>

            </div>


            <div class="accordion-item">

                <h3 class="accordion-header">

                    <button
                        class="accordion-button collapsed"
                        type="button"
                        data-bs-toggle="collapse"
                        data-bs-target="#q2"
                    >
                        Can I book a date in the past?
                    </button>

                </h3>

                <div
                    id="q2"
                    class="accordion-collapse collapse"
                    data-bs-parent="#faq"
                >

                    <div class="accordion-body">
                        No. The booking form and server reject dates
                        before today.
                    </div>

                </div>

            </div>


            <div class="accordion-item">

                <h3 class="accordion-header">

                    <button
                        class="accordion-button collapsed"
                        type="button"
                        data-bs-toggle="collapse"
                        data-bs-target="#q3"
                    >
                        Can I make more than one booking?
                    </button>

                </h3>

                <div
                    id="q3"
                    class="accordion-collapse collapse"
                    data-bs-parent="#faq"
                >

                    <div class="accordion-body">
                        Each registered customer can make only one booking
                        for the same activity and date.
                    </div>

                </div>

            </div>

        </div>

    </div>

</section>


<?php require __DIR__ . '/includes/footer.php'; ?>

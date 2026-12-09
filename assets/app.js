
document.addEventListener('DOMContentLoaded', function () {

    const tour = document.getElementById('tour');
    const date = document.getElementById('date');
    const people = document.getElementById('people');
    const availability = document.getElementById('availability');
    const tourTotal = document.getElementById('tourTotal');
    const bookingSubmit = document.getElementById('bookingSubmit');

    if (!tour || !date || !availability) {
        return;
    }

    function updateTourTotal() {
        if (!tourTotal || !tour || !people) return;
        const selected = tour.options[tour.selectedIndex];
        if (!selected || !selected.dataset.price) {
            tourTotal.textContent = '';
            return;
        }
        const peopleCount = Math.max(1, Number(people.value) || 1);
        const total = (Number(selected.dataset.price) * peopleCount);
        tourTotal.textContent = 'Estimated total: ' + selected.dataset.currency + ' ' + total.toFixed(2);
    }

    async function checkAvailability() {

        if (!tour.value || !date.value) {
            availability.textContent =
                'Select a tour and date to check availability.';
            if (bookingSubmit) bookingSubmit.disabled = true;
            return;
        }

        if (bookingSubmit) bookingSubmit.disabled = true;
        availability.textContent = 'Checking available seats...';

        try {

            const params = new URLSearchParams({
                tour: tour.value,
                date: date.value
            });

            const response = await fetch(
                'booking/availability.php?' + params.toString()
            );

            const data = await response.json();

            if (data.error || data.scheduled === false) {
                availability.textContent = data.message || data.error || 'No tour is scheduled for this date.';
                if (bookingSubmit) bookingSubmit.disabled = true;
                return;
            }

            availability.textContent = data.is_open
                ? data.available + ' seats available'
                : 'Bookings are closed for this date.';

            if (bookingSubmit) {
                bookingSubmit.disabled = !(data.is_open && data.available > 0);
            }

            if (people) {
                people.max = Math.max(1, data.available);

                if (Number(people.value) > data.available) {
                    people.value = data.available || 1;
                }
            }

        } catch (error) {

            availability.textContent =
                'Could not check availability. Please try again.';
            if (bookingSubmit) bookingSubmit.disabled = true;

        }
    }

    tour.addEventListener('change', function () { updateTourTotal(); checkAvailability(); });
    date.addEventListener('change', checkAvailability);

    if (people) {
        people.addEventListener('input', function () {
            const max = Number(people.max);

            if (Number(people.value) > max) {
                people.value = max;
            }
            updateTourTotal();
        });
    }

    // Automatically select an activity from a tour card.
    document.querySelectorAll('[data-tour]').forEach(function (link) {

        link.addEventListener('click', function () {

            tour.value = this.dataset.tour;

            updateTourTotal();
            checkAvailability();

        });

    });

    updateTourTotal();
    if (bookingSubmit) bookingSubmit.disabled = true;

});

# Ocean & River Adventures — PHP/MySQL booking website

## Requirements
- XAMPP (Apache, PHP 8.1+ and MySQL/MariaDB)
- A web browser
- Internet connection for Bootstrap, Google Fonts and the sample Unsplash photos

## Install on Windows / XAMPP
1. Extract `safari-adventure.zip`.
2. Copy the `safari-adventure` folder into `C:\xampp\htdocs\`.
3. Open XAMPP Control Panel and start **Apache** and **MySQL**.
4. Open `http://localhost/phpmyadmin`.
5. Choose **Import**, select `database.sql`, and import it.
6. Open `config/config.php`. The default `BASE_URL` is `/safari-adventure` for this XAMPP folder. If you rename the folder, update it. Set `$dbUser` and `$dbPass` to match your MySQL setup. XAMPP defaults are usually `root` and an empty password.
7. Open `http://localhost/safari-adventure/`.
8. Open `http://localhost/safari-adventure/admin/setup.php` to create the first admin account. Use a strong password of at least 12 characters.
9. **After creating the admin account, delete `admin/setup.php` from the project folder.**
10. Sign in at `http://localhost/safari-adventure/admin/login.php`.

## Important: create tour dates before customers can book
1. Sign in to the admin portal.
2. Open **Manage dates**.
3. Add a date for Whale Watching, Fishing Trips or River Safari.
4. Set capacity from 1 to 20 (normally 20).
5. Customers can now select that activity and date on the home page.

## Project folders
- `account/` contains customer login, registration and logout pages.
- `booking/` contains booking, availability, ticket and booking-history pages.
- `payments/` contains checkout and PayPal-related pages.
- `admin/`, `config/`, `includes/`, `assets/` and `images/` contain the admin portal, configuration, shared templates/functions and static files.
- `index.php` remains at the project root as the website homepage.

## Booking rules implemented
- Maximum capacity is configurable up to 20 for each activity/date.
- A customer cannot book the same activity/date again using the same email OR phone number.
- Past dates are rejected by both browser and PHP server validation.
- Bookings are protected by a database transaction and a row lock, so simultaneous requests cannot oversell the available seats.
- Admin cancellation restores the booked seats.
- Availability is shown when a customer selects an activity and date.

## Customise before going live
- Replace the sample business name, phone, email and photos with your own details.
- Update the location and tour descriptions.
- Add real safety, cancellation, weather and refund policies.
- Configure HTTPS, secure database credentials and regular database backups.
- Set up email/SMS verification before treating email/phone as proof of a person's identity.
- Integrate a payment gateway only after registering with a supported payment provider.
- Test bookings and cancellations thoroughly before accepting real customers.

## Important limitations
This starter project identifies a repeat customer by email OR phone number. It does not verify ownership of those details. Someone could use another person's details. For stronger identity checks, add OTP verification or customer accounts. Online payments, automated email delivery, and SMS notifications are not included in this version.

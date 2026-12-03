# BannerPro — Custom Banner Ordering System

A functional, responsive custom banner ordering and management system built with PHP, MySQL, JavaScript, HTML and CSS.

## Overview

BannerPro allows customers to configure custom banners, select printing materials and finishing options, upload artwork, receive instant price calculations and submit orders.

The administration portal provides centralized control over product configuration, pricing, dimension limits, customer orders and artwork files.

## Screenshots & Application Preview

### Customer Experience

#### Custom Banner Configurator
![Customer Configurator](docs/screenshots/01-Customer-Configurator.png)

#### Live Pricing, Finishing Options & Artwork Upload
![Live Pricing](docs/screenshots/02-Live-Pricing-Finishing-Artwork.png)

#### Order Summary
![Order Summary](docs/screenshots/03-Order-Summary.png)

### Administration Portal

#### Admin Dashboard
![Admin Dashboard](docs/screenshots/04-Admin-Dashboard.png)

#### Materials Management
![Materials Management](docs/screenshots/05-Materials-Management.png)

#### Finishing Options Management
![Finishing Management](docs/screenshots/06-Finishing-Management.png)

#### Store Settings
![Store Settings](docs/screenshots/07-Store-Settings.png)

### Responsive Mobile Experience

<p align="center">
  <img src="docs/screenshots/08-Mobile-Banner-Preview.png" width="30%" alt="Mobile Banner Preview">
  <img src="docs/screenshots/09-Mobile-Live-Pricing.png" width="30%" alt="Mobile Live Pricing">
  <img src="docs/screenshots/10-Mobile-Artwork-Upload.png" width="30%" alt="Mobile Artwork Upload">
</p>

---


## Key Features

### Customer Configurator

- Custom banner dimensions.
- Multiple measurement units: cm, m, ft and in.
- Interactive banner preview.
- Dynamic material selection.
- Configurable dimension limits.
- Multiple finishing options.
- Real-time pricing and order summary.
- Quantity selection.
- Drag-and-drop artwork upload.
- Artwork instructions.
- Order submission and unique order references.
- Responsive desktop and mobile interface.

### Administration Portal

- Secure administrator authentication.
- Dashboard with order statistics.
- Material creation and editing.
- Material activation and deactivation.
- Configurable material prices and dimension limits.
- Finishing option management.
- Customer order search and filtering.
- Order status management.
- Protected artwork downloads.
- Historical order pricing.
- Configurable currency, quantity limits and upload restrictions.

### Pricing Engine

Pricing is calculated on the server using current database configuration.

Supported pricing methods:

- Material price per square meter.
- Fixed finishing charges.
- Finishing charges per square meter.
- Finishing charges per linear meter of the full banner perimeter.
- Quantity-based order totals.

All submitted orders are recalculated on the server before storage.

## Technology Stack

- PHP 8.3
- MySQL / MariaDB
- PDO
- JavaScript (Vanilla JS)
- HTML5
- CSS3
- Apache
- Lucide Icons

No frontend framework or paid third-party service is required.

## Project Structure

| Directory | Purpose |
|---|---|
| admin/ | Administration portal |
| api/ | Catalog, pricing and order endpoints |
| assets/ | Customer interface styles and scripts |
| config/ | Database configuration |
| database/ | Database installation schema |
| includes/ | Pricing and upload services |
| scripts/ | Administrator creation utility |
| uploads/ | Protected artwork storage |

## Installation

1. Install PHP 8.1 or newer, MySQL or MariaDB, and Apache.
2. Enable PDO MySQL, Fileinfo and Mbstring PHP extensions.
3. Copy the project into the web server document root.
4. Import database/schema.sql using an authorized database account.
5. Configure the database connection.
6. Ensure the uploads directory is writable by PHP and protected from direct HTTP access.
7. Create an administrator account using the included CLI utility.
8. Open the application in your browser.

### XAMPP Installation

Copy the project to:

`C:\xampp\htdocs\BannerPro`

Start Apache and MySQL.

Import the database schema from the project directory:

`cmd /c "C:\xampp\mysql\bin\mysql.exe -u root < database\schema.sql"`

Create an administrator account:

`C:\xampp\php\php.exe scripts\create-admin.php`

Follow the prompts to enter a username and a strong password.

### Application URLs

Customer interface:

`http://localhost/BannerPro/`

Administration portal:

`http://localhost/BannerPro/admin/`

## Database Configuration

The application supports the following environment variables:

- BANNERPRO_DB_HOST
- BANNERPRO_DB_PORT
- BANNERPRO_DB_NAME
- BANNERPRO_DB_USER
- BANNERPRO_DB_PASS

Local XAMPP defaults are provided for development only.

Production deployments must use a dedicated database account with limited privileges.

## API Endpoints

| Method | Endpoint | Purpose |
|---|---|---|
| GET | api/health.php | Application health check |
| GET | api/catalog.php | Active materials, finishing options and settings |
| POST | api/pricing.php | Server-side price calculation |
| POST | api/orders.php | Order submission and artwork upload |

## Security Features

- Password hashing.
- PDO prepared statements.
- CSRF protection for administrator forms.
- Administrator session management.
- Persistent IP-based login attempt restrictions.
- Server-side input validation.
- File extension, MIME type and size validation.
- Randomized artwork storage filenames.
- Protected internal directories.
- Authenticated artwork downloads.
- Database transactions for order creation.

## Production Deployment Notes

Before deploying publicly:

- Enable HTTPS.
- Disable PHP error display.
- Configure secure database credentials.
- Verify Apache access restrictions.
- Configure upload and POST size limits.
- Add public endpoint rate limiting and duplicate-order protection.
- Configure periodic database backups and login-attempt cleanup.
- Consider malware scanning for uploaded artwork.
- Restrict public access to application health information where appropriate.

## Customization and Integration

The application is designed as a standalone implementation that can be adapted to an existing printing website.

Materials, prices, finishing options, dimensions and upload restrictions can be managed from the administration portal.

Integration with an existing website theme, checkout system or payment gateway requires access to the target website and its technical environment.

The included catalog prices are demonstration values and should be reviewed before commercial use.

## Third-Party Components

Lucide Icons is used for administration interface icons. Its applicable license must be included with the distributed library.

## Version

BannerPro v1.0.0
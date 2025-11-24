# Indoor Hub — Integrated Indoor Facility Reservation & Management System

A comprehensive web-based platform for managing indoor sports facility reservations with role-based access control and complete administrative interface.

## 🚀 Features

### Core System
- **Multi-Role System**: Administrator, Centre Manager, Trainer, and Registered User roles
- **Facility Management**: Complete centre and slot management
- **Booking System**: Real-time slot booking with payment integration  
- **User Management**: User registration, authentication, and profile management
- **Responsive Design**: Mobile-friendly Bootstrap-based interface

### Admin Dashboard Features ✅
- **Users Management**: Search, filter, status toggle, role management, comprehensive statistics
- **Centres Management**: Add/edit centres with modal forms, manager assignment, status management
- **Bookings Management**: Status workflow, revenue tracking, filtering by date/centre/status
- **Reports & Analytics**: Revenue trends, centre performance, top users, comprehensive statistics
- **Feedback Management**: User feedback with ratings, admin responses, status tracking
- **System Settings**: General, booking, payment, notification, and security configuration

### Enhanced UI/UX
- **Interactive Homepage**: Sports icons grid with floating animations, professional hero section
- **Login System**: Pre-filled demo credentials for easy testing
- **Dashboard Navigation**: Intuitive sidebar navigation with proper role-based access

## 🛠️ Technology Stack

- **Backend**: PHP 8.x with PDO
- **Database**: MySQL 5.7+ with comprehensive schema
- **Frontend**: HTML5, CSS3, JavaScript, Bootstrap 5.3.0
- **Icons**: Font Awesome 6.0
- **Server**: Apache (XAMPP)
- **Authentication**: Session-based with role validation

## 📦 Installation

1. Clone or download the project into your XAMPP `htdocs` folder.
2. Start Apache and MySQL from the XAMPP Control Panel.
3. Create the database by importing `config/schema.sql` (use phpMyAdmin or the MySQL CLI).
4. Update database credentials in `config/database.php` if necessary.
5. Open your browser and visit `http://localhost/Integrated%20Indoor%20Facility%20Reservation%20&%20MS/` 
## 🔑 Demo Credentials

Use the following demo administrator credentials for testing:

- Email: `admin@indoorhub.com`
- Password: `admin123`

The login form is pre-filled with these credentials for convenience in demos.

## 📁 Project structure

Key files and folders (top-level view):

```
admin/                # Admin panel (dashboard, users, centres, bookings, reports, feedback, settings)
assets/               # CSS, JS, images
classes/              # PHP OOP classes (User, Administrator, CentreManager, Trainer, RegisteredUser)
config/               # DB connection, schema, setup scripts
includes/             # auth.php, functions.php (utilities)
user/                 # User-facing pages and dashboard
centre_details.php    # Centre information and queries
index.php             # Home page (hero/landing)
login.php, register.php, payment.php
```

## 👥 User Roles & Capabilities

### 1. Administrator 🛡️
- **Full System Access**: All users, centres, bookings, reports
- **User Management**: Create, edit, deactivate users, change roles
- **Centre Management**: Add centres, assign managers, set pricing
- **Revenue Analytics**: Daily/monthly reports, performance metrics
- **Feedback Oversight**: Respond to user feedback, track satisfaction
- **System Configuration**: Payment settings, notification preferences

### 2. Centre Manager 🏢
- **Assigned Centres**: Manage specific centre(s) and their bookings
- **Slot Management**: Create and modify time slots
- **Local Reports**: Centre-specific performance data
- **Booking Oversight**: Approve/modify bookings for their centres

### 3. Trainer 🏃‍♂️
- **Schedule Management**: Set availability and training slots
- **Session Tracking**: Manage training sessions and client bookings
- **Performance Reports**: Track training statistics

### 4. Registered User 📅
- **Facility Booking**: Browse and book available slots
- **Payment Processing**: Secure online payments
- **Booking History**: View past and upcoming reservations
- **Feedback System**: Rate and review facilities

## 🎯 Key features implemented

Authentication
- Session-based login with role validation
- Secure password hashing
- Role-based dashboard redirects
- Demo credentials included for testing

Database integration
- Fixed SQL issues (notably in `centre_details.php`)
- Proper JOINs for bookings and slots
- Resolved undefined array key notices
- Complete database schema in `config/schema.sql`

Admin dashboard
- Users: search, filter, role management, statistics
- Centres: add/edit with modal forms and manager assignment
- Bookings: status workflow and revenue tracking
- Reports: analytics and performance views
- Feedback: user feedback management
- Settings: system configuration panels

UI/UX
- Interactive homepage with icons and animations
- Polished hero section and responsive Bootstrap-based layout

## 🔧 Recent fixes & improvements

1. Login system: fixed authentication flow and added demo credentials
2. Database queries: resolved SQL errors in `centre_details.php`
3. User class: fixed undefined array key notices using null coalescing
4. Homepage: added interactive elements and animations
5. Admin panel: built out functional interfaces (users, centres, bookings, reports)

## 🚦 Getting started

1. Login as admin: use `admin@indoorhub.com` / `admin123`
2. Explore the dashboard (Users, Centres, Bookings)
3. Manage data: add centres, assign managers, process bookings
4. Generate reports and review revenue/usage metrics
5. Configure system settings (payments, notifications, security)

## 📊 Database Schema

The system includes comprehensive tables:
- `users` - All system users with roles
- `indoor_centres` - Facility information
- `slots` - Time slot management
- `bookings` - Reservation records
- `trainers` - Trainer-specific data
- `feedback` - User feedback and ratings
- Complete relationships with foreign keys

## 🔜 Future Enhancements

- Real-time notifications
- Advanced reporting dashboards
- Mobile app integration
- Payment gateway integration
- Email notification system
- Two-factor authentication

## 📝 License

This project is provided for educational and demonstration purposes.

---

**Ready to use!** All admin dashboard functions are now working. Login with the demo credentials and explore the complete administrative interface.

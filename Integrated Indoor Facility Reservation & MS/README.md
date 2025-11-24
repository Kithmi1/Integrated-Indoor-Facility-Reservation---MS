# Indoor Hub - Integrated Indoor Facility Reservation & Management System

## Project Overview

Indoor Hub is a comprehensive web-based system for managing indoor sports facility reservations in Sri Lanka. This system addresses the inefficiencies of traditional manual booking processes by providing a centralized, user-friendly platform for facility management and reservations.

## Features

### Core Functionalities
- **Real-time Booking System**: View availability and book facilities instantly
- **User Management**: Role-based access control for different user types
- **Trainer Integration**: Book professional coaches, referees, and fitness trainers
- **Payment Processing**: Secure online payment system
- **Feedback System**: Rate and review facilities and trainers
- **Reporting & Analytics**: Generate usage, revenue, and performance reports

### User Roles
1. **Administrator**: Full system control and management
2. **Centre Manager**: Manage assigned facility operations
3. **Trainer/Coach/Referee**: Manage availability and sessions
4. **Registered User**: Book facilities and trainers
5. **Visitor**: Browse facilities (limited access)

## Technology Stack

### Frontend
- HTML5
- CSS3 (Custom styling with Bootstrap integration)
- JavaScript (Vanilla JS)
- Bootstrap 5.3.0
- Font Awesome 6.0.0

### Backend
- PHP 8.x (Object-Oriented Programming)
- MySQL Database
- PDO for database operations

### Development Tools
- XAMPP Server
- Visual Studio Code
- StarUML (for diagrams)
- GitHub (version control)

## System Architecture

The system follows the Object-Oriented Programming paradigm with the following class structure:

### Main Classes
- `User` (Abstract base class)
- `Administrator` (extends User)
- `CentreManager` (extends User)
- `Trainer` (extends User)
- `RegisteredUser` (extends User)
- `Visitor` (extends User)

### Core Entities
- Indoor Centres
- Slots (Time slots)
- Bookings
- Payments
- Feedback
- Reports

## Database Schema

The system uses a MySQL database with the following main tables:
- `users` - User management
- `indoor_centres` - Facility information
- `trainers` - Trainer-specific data
- `slots` - Time slot management
- `bookings` - Reservation records
- `payments` - Payment transactions
- `feedback` - User reviews and ratings
- `reports` - System analytics
- `notifications` - User notifications

## Installation Instructions

### Prerequisites
- XAMPP Server (Apache + MySQL + PHP)
- Web browser (Chrome, Firefox, Safari, etc.)
- Text editor (VS Code recommended)

### Setup Steps

1. **Install XAMPP**
   - Download and install XAMPP from [https://www.apachefriends.org/](https://www.apachefriends.org/)
   - Start Apache and MySQL services

2. **Clone/Copy Project**
   ```bash
   # Copy the project folder to XAMPP htdocs directory
   C:\xampp\htdocs\Integrated Indoor Facility Reservation & MS\
   ```

3. **Database Setup**
   - Open phpMyAdmin (http://localhost/phpmyadmin)
   - Create a new database named `indoor_hub_db`
   - Import the SQL schema from `config/schema.sql`

4. **Configuration**
   - Update database credentials in `config/database.php` if needed
   - Ensure all file permissions are set correctly

5. **Access the System**
   - Open web browser
   - Navigate to: `http://localhost/Integrated Indoor Facility Reservation & MS/`

### Default Login Credentials

| Role | Email | Password |
|------|-------|----------|
| Administrator | admin@indoorhub.com | admin123 |

## Project Structure

```
Integrated Indoor Facility Reservation & MS/
├── admin/                  # Administrator dashboard and functions
├── centre_manager/         # Centre manager interface
├── trainer/               # Trainer/coach interface
├── user/                  # Regular user interface
├── assets/
│   ├── css/              # Custom stylesheets
│   ├── js/               # JavaScript files
│   └── images/           # Image assets
├── classes/              # PHP class definitions
├── config/               # Database and configuration files
├── includes/             # Common PHP includes
├── index.php             # Main landing page
├── login.php             # User authentication
├── register.php          # User registration
└── README.md            # This file
```

## Development Methodology

This project follows the **Waterfall Software Development Methodology**:

1. **Requirements Gathering** - Analyzed pain points of manual booking systems
2. **System Design** - Created UML diagrams and database schema
3. **Implementation** - Developed using PHP OOP and modern web technologies
4. **Testing** - Unit testing and integration testing
5. **Deployment** - Local XAMPP deployment
6. **Maintenance** - Ongoing improvements and bug fixes

## Key Features Implementation

### Real-time Availability
- Dynamic slot status updates
- Calendar-based booking interface
- Automatic conflict prevention

### User Management
- Role-based access control
- Secure authentication system
- Profile management capabilities

### Booking System
- Multi-step booking process
- Trainer integration
- Payment processing
- Cancellation and modification options

### Reporting System
- Usage analytics
- Revenue reports
- Performance metrics
- Data export capabilities

## Security Features

- Password hashing using PHP's `password_hash()`
- SQL injection prevention using PDO prepared statements
- Session management and timeout
- CSRF token protection
- Input validation and sanitization

## Responsive Design

The system is fully responsive and works on:
- Desktop computers
- Tablets
- Mobile phones
- Various screen sizes and orientations

## Future Enhancements

- Mobile application development
- SMS notifications
- Advanced analytics dashboard
- Integration with payment gateways
- Multi-language support
- API development for third-party integrations

## Support and Documentation

For technical support or questions:
- Review the inline code documentation
- Check the database schema in `config/schema.sql`
- Refer to the UML diagrams (if available)

## Team Information

**Group No:** IIT 08

**Team Members:**
1. K.Shathyavani - UWU/IIT/22/073
2. M.M.B.Shahidh - UWU/IIT/22/074
3. D.M.M.K.Premalal - UWU/IIT/22/082
4. M.N.Najeem - UWU/IIT/22/084

**Supervisor:** MR.H.P.D.P.Pathirana
**Co-supervisor:** Ms.K.W.H.M.I.Madhuwanthi

**Institution:** Uva Wellassa University of Sri Lanka  
**Department:** Computer Science and Informatics  
**Faculty:** Applied Sciences  
**Program:** Industrial Information Technology  
**Course:** IIT 271-2 (Project I)  
**Year:** 2025

## License

This project is developed as part of an academic requirement and is intended for educational purposes.

---

**© 2025 Indoor Hub - Integrated Indoor Facility Reservation & Management System**

-- Indoor Hub Database Schema
-- Integrated Indoor Facility Reservation & Management System

CREATE DATABASE IF NOT EXISTS indoor_hub_db;
USE indoor_hub_db;

-- Users table (Main user table)
CREATE TABLE users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('Administrator', 'CentreManager', 'Trainer', 'RegisteredUser', 'Visitor') NOT NULL,
    phone VARCHAR(20),
    status ENUM('Active', 'Inactive') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Indoor Centres table
CREATE TABLE indoor_centres (
    centre_id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    location VARCHAR(500) NOT NULL,
    capacity INT NOT NULL,
    facilities TEXT,
    price_per_slot DECIMAL(10,2) NOT NULL,
    photos TEXT,
    status ENUM('Open', 'Maintenance', 'Closed') DEFAULT 'Open',
    manager_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (manager_id) REFERENCES users(user_id) ON DELETE SET NULL
);

-- Trainers table (extends users)
CREATE TABLE trainers (
    trainer_id INT PRIMARY KEY,
    specialization ENUM('Coach', 'Referee', 'Fitness', 'Other') NOT NULL,
    availability_schedule TEXT,
    centre_id INT,
    hourly_rate DECIMAL(10,2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (trainer_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (centre_id) REFERENCES indoor_centres(centre_id) ON DELETE SET NULL
);

-- Slots table
CREATE TABLE slots (
    slot_id INT PRIMARY KEY AUTO_INCREMENT,
    centre_id INT NOT NULL,
    date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    status ENUM('Available', 'Pending', 'Booked', 'Cancelled') DEFAULT 'Available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (centre_id) REFERENCES indoor_centres(centre_id) ON DELETE CASCADE
);

-- Bookings table
CREATE TABLE bookings (
    booking_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    slot_id INT NOT NULL,
    trainer_id INT NULL,
    booking_datetime TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('Pending', 'Confirmed', 'Cancelled', 'Completed') DEFAULT 'Pending',
    type ENUM('Facility', 'Trainer', 'Both') DEFAULT 'Facility',
    total_amount DECIMAL(10,2) NOT NULL,
    special_requests TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (slot_id) REFERENCES slots(slot_id) ON DELETE CASCADE,
    FOREIGN KEY (trainer_id) REFERENCES trainers(trainer_id) ON DELETE SET NULL
);

-- Payments table
CREATE TABLE payments (
    payment_id INT PRIMARY KEY AUTO_INCREMENT,
    booking_id INT NOT NULL,
    payment_method ENUM('Card', 'Mobile', 'Cash', 'Bank Transfer') NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    status ENUM('Paid', 'Unpaid', 'Refunded', 'Failed') DEFAULT 'Unpaid',
    transaction_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    transaction_id VARCHAR(255),
    FOREIGN KEY (booking_id) REFERENCES bookings(booking_id) ON DELETE CASCADE
);

-- Feedback table
CREATE TABLE feedback (
    feedback_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    centre_id INT NULL,
    trainer_id INT NULL,
    booking_id INT NULL,
    rating INT CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('Pending', 'Responded', 'Closed') DEFAULT 'Pending',
    admin_response TEXT NULL,
    responded_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (centre_id) REFERENCES indoor_centres(centre_id) ON DELETE CASCADE,
    FOREIGN KEY (trainer_id) REFERENCES trainers(trainer_id) ON DELETE CASCADE,
    FOREIGN KEY (booking_id) REFERENCES bookings(booking_id) ON DELETE CASCADE
);

-- Reports table
CREATE TABLE reports (
    report_id INT PRIMARY KEY AUTO_INCREMENT,
    generated_by INT NOT NULL,
    report_type ENUM('Usage', 'Revenue', 'Performance', 'Trainer') NOT NULL,
    report_data TEXT,
    generated_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (generated_by) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Notifications table
CREATE TABLE notifications (
    notification_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    message TEXT NOT NULL,
    type ENUM('Booking', 'Payment', 'Reminder', 'System') NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Password Reset table
CREATE TABLE password_resets (
    user_id INT PRIMARY KEY,
    token VARCHAR(255) NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Insert default admin user
INSERT INTO users (name, email, password, role, phone, status) VALUES 
('System Administrator', 'admin@indoorhub.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', '0771234567', 'Active');

-- Insert sample indoor centres
INSERT INTO indoor_centres (name, location, capacity, facilities, price_per_slot, status) VALUES 
('Colombo Sports Complex', 'Colombo 07, Sri Lanka', 50, 'Basketball, Volleyball, Badminton, Air Conditioning', 2500.00, 'Open'),
('Kandy Indoor Arena', 'Kandy, Sri Lanka', 40, 'Basketball, Futsal, Badminton', 2000.00, 'Open'),
('Galle Sports Hub', 'Galle, Sri Lanka', 30, 'Volleyball, Badminton, Table Tennis', 1500.00, 'Open');

-- Insert sample slots for each centre (next 7 days)
INSERT INTO slots (centre_id, date, start_time, end_time, status) VALUES
-- Colombo Sports Complex slots
(1, CURDATE(), '08:00:00', '10:00:00', 'Available'),
(1, CURDATE(), '10:00:00', '12:00:00', 'Available'),
(1, CURDATE(), '14:00:00', '16:00:00', 'Available'),
(1, CURDATE(), '16:00:00', '18:00:00', 'Available'),
(1, CURDATE(), '18:00:00', '20:00:00', 'Available'),
-- Kandy Indoor Arena slots
(2, CURDATE(), '09:00:00', '11:00:00', 'Available'),
(2, CURDATE(), '11:00:00', '13:00:00', 'Available'),
(2, CURDATE(), '15:00:00', '17:00:00', 'Available'),
(2, CURDATE(), '17:00:00', '19:00:00', 'Available'),
-- Galle Sports Hub slots
(3, CURDATE(), '08:00:00', '10:00:00', 'Available'),
(3, CURDATE(), '10:00:00', '12:00:00', 'Available'),
(3, CURDATE(), '14:00:00', '16:00:00', 'Available'),
(3, CURDATE(), '16:00:00', '18:00:00', 'Available');

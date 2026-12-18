-- AIRVAULT | Airline Management System
-- Public database schema for MySQL / MariaDB.
-- Contains no account records, credentials, password hashes or private data.
-- Import into a local database, then create an administrator securely.
-- Passwords must be generated with PHP password_hash().
-- Existing tables are not dropped or modified by this script.

CREATE DATABASE IF NOT EXISTS airline_management_system
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE airline_management_system;

-- 1) Users: login and role-based access
CREATE TABLE IF NOT EXISTS users (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('Admin', 'Operations Staff', 'Maintenance Staff') NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2) Aircraft: aircraft information
CREATE TABLE IF NOT EXISTS aircraft (
    aircraft_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    registration_number VARCHAR(20) NOT NULL UNIQUE,
    manufacturer VARCHAR(60) NOT NULL,
    model VARCHAR(60) NOT NULL,
    capacity SMALLINT UNSIGNED NOT NULL,
    status ENUM('Active', 'Inactive', 'Under Maintenance') NOT NULL DEFAULT 'Active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_aircraft_capacity CHECK (capacity > 0)
) ENGINE=InnoDB;

-- 3) Flights: flight schedules; each flight is assigned to one aircraft
CREATE TABLE IF NOT EXISTS flights (
    flight_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    flight_number VARCHAR(20) NOT NULL,
    aircraft_id INT UNSIGNED NOT NULL,
    departure_airport VARCHAR(100) NOT NULL,
    arrival_airport VARCHAR(100) NOT NULL,
    departure_time DATETIME NOT NULL,
    arrival_time DATETIME NOT NULL,
    status ENUM('Scheduled', 'Delayed', 'Cancelled', 'Completed') NOT NULL DEFAULT 'Scheduled',
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_flights_aircraft
      FOREIGN KEY (aircraft_id) REFERENCES aircraft(aircraft_id)
      ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_flights_created_by
      FOREIGN KEY (created_by) REFERENCES users(user_id)
      ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT chk_flight_times CHECK (arrival_time > departure_time),
    INDEX idx_flights_departure_time (departure_time),
    INDEX idx_flights_status (status)
) ENGINE=InnoDB;

-- 4) Maintenance: fault/maintenance records and status tracking
CREATE TABLE IF NOT EXISTS maintenance (
    maintenance_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    aircraft_id INT UNSIGNED NOT NULL,
    issue_description TEXT NOT NULL,
    priority ENUM('Low', 'Medium', 'High', 'Critical') NOT NULL DEFAULT 'Medium',
    status ENUM('Reported', 'In Progress', 'Completed') NOT NULL DEFAULT 'Reported',
    reported_by INT UNSIGNED NULL,
    assigned_to INT UNSIGNED NULL,
    reported_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    scheduled_date DATE NULL,
    completed_at DATETIME NULL,
    resolution_notes TEXT NULL,
    CONSTRAINT fk_maintenance_aircraft
      FOREIGN KEY (aircraft_id) REFERENCES aircraft(aircraft_id)
      ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_maintenance_reported_by
      FOREIGN KEY (reported_by) REFERENCES users(user_id)
      ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_maintenance_assigned_to
      FOREIGN KEY (assigned_to) REFERENCES users(user_id)
      ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_maintenance_status (status),
    INDEX idx_maintenance_aircraft (aircraft_id)
) ENGINE=InnoDB;

CREATE DATABASE ev_station;

USE ev_station;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100),
    email VARCHAR(100) UNIQUE,
    password VARCHAR(255) NOT NULL
);

CREATE TABLE bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    charge_type ENUM('Solar', 'AC'),
    slot_time DATETIME,
    duration INT,
    battery_soc INT,
    rate DECIMAL(5,2),
    otp VARCHAR(6),
    verified BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);
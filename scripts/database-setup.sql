-- Create database
CREATE DATABASE IF NOT EXISTS peminjaman-kendaraan;
USE peminjaman-kendaraan;

-- Tabel Pengguna
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel Kendaraan
CREATE TABLE vehicles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    type VARCHAR(50) NOT NULL,
    license_plate VARCHAR(20) UNIQUE NOT NULL,
    condition_description TEXT,
    photo VARCHAR(255),
    status ENUM('available', 'borrowed', 'maintenance') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel Peminjaman
CREATE TABLE borrowings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    vehicle_id INT NOT NULL,
    borrow_date DATETIME NOT NULL,
    return_date DATETIME NULL,
    purpose TEXT NOT NULL,
    return_condition TEXT NULL,
    return_photo VARCHAR(255) NULL,
    status ENUM('active', 'completed') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id)
);

-- Admin Default (password: admin123)
INSERT INTO users (full_name, email, password, role) VALUES 
('Administrator', 'admin@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Sampel Kendaraan
INSERT INTO vehicles (name, type, license_plate, condition_description, status) VALUES 
('Toyota Avanza', 'MPV', 'B 1234 ABC', 'Kondisi baik, AC dingin, mesin normal', 'available'),
('Honda Civic', 'Sedan', 'B 5678 DEF', 'Kondisi sangat baik, baru servis', 'available'),
('Mitsubishi Pajero', 'SUV', 'B 9012 GHI', 'Kondisi baik, cocok untuk perjalanan jauh', 'available'),
('Daihatsu Xenia', 'MPV', 'B 3456 JKL', 'Kondisi baik, hemat BBM', 'maintenance');

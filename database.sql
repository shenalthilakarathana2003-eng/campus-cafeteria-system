CREATE DATABASE IF NOT EXISTS cafeteria CHARACTER SET utf8mb4;
USE cafeteria;
CREATE TABLE users(id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, email VARCHAR(150) NOT NULL UNIQUE,
 password VARCHAR(255) NOT NULL, role ENUM('student','staff','kitchen','manager','admin') NOT NULL DEFAULT 'student',
 active TINYINT NOT NULL DEFAULT 1);
CREATE TABLE meals(id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, details VARCHAR(255), price DECIMAL(8,2) NOT NULL,
 diet ENUM('veg','non-veg') NOT NULL DEFAULT 'non-veg');
CREATE TABLE menu(id INT AUTO_INCREMENT PRIMARY KEY, meal_id INT NOT NULL, day DATE NOT NULL, qty INT NOT NULL,
 UNIQUE(meal_id,day), FOREIGN KEY(meal_id) REFERENCES meals(id));
CREATE TABLE orders(id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, menu_id INT NOT NULL, qty INT NOT NULL,
 price DECIMAL(8,2) NOT NULL, slot TIME NOT NULL, status ENUM('pending','preparing','ready','collected','cancelled') NOT NULL DEFAULT 'pending',
 FOREIGN KEY(user_id) REFERENCES users(id), FOREIGN KEY(menu_id) REFERENCES menu(id));
CREATE TABLE plans(user_id INT NOT NULL, menu_id INT NOT NULL, PRIMARY KEY(user_id,menu_id),
 FOREIGN KEY(user_id) REFERENCES users(id), FOREIGN KEY(menu_id) REFERENCES menu(id));

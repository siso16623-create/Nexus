CREATE DATABASE IF NOT EXISTS ubma_smart_rooms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ubma_smart_rooms;
CREATE TABLE faculties(id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(150) NOT NULL);
CREATE TABLE buildings(id INT AUTO_INCREMENT PRIMARY KEY,faculty_id INT NOT NULL,code VARCHAR(30) UNIQUE,name VARCHAR(150) NOT NULL,latitude DECIMAL(10,7) NOT NULL,longitude DECIMAL(10,7) NOT NULL,FOREIGN KEY(faculty_id) REFERENCES faculties(id));
CREATE TABLE departments(id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(150) NOT NULL);
CREATE TABLE rooms(id INT AUTO_INCREMENT PRIMARY KEY,building_id INT NOT NULL,department_id INT NULL,code VARCHAR(40) UNIQUE NOT NULL,name VARCHAR(150) NOT NULL,room_type ENUM('amphitheatre','td_tp','teaching_lab','meeting','videoconference','sports') NOT NULL,floor INT DEFAULT 0,capacity_nominal INT NOT NULL,capacity_max INT NOT NULL,status ENUM('available','maintenance') DEFAULT 'available',description TEXT,FOREIGN KEY(building_id) REFERENCES buildings(id),FOREIGN KEY(department_id) REFERENCES departments(id) ON DELETE SET NULL,CHECK(capacity_max>=capacity_nominal));
CREATE TABLE equipment(id INT AUTO_INCREMENT PRIMARY KEY,code VARCHAR(20) UNIQUE,name VARCHAR(100) UNIQUE);
CREATE TABLE room_equipment(room_id INT NOT NULL,equipment_id INT NOT NULL,quantity INT DEFAULT 1,PRIMARY KEY(room_id,equipment_id),FOREIGN KEY(room_id) REFERENCES rooms(id) ON DELETE CASCADE,FOREIGN KEY(equipment_id) REFERENCES equipment(id));

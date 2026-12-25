CREATE DATABASE IF NOT EXISTS studenttask_db
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE studenttask_db;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
);

CREATE TABLE IF NOT EXISTS tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    titre VARCHAR(150) NOT NULL,
    description TEXT,
    priorite VARCHAR(20) NOT NULL DEFAULT 'Moyenne',
    statut VARCHAR(20) NOT NULL DEFAULT 'À faire',
    date_limite DATE,
    FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE
);

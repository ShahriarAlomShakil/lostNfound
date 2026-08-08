-- database.sql (Step 2)

CREATE DATABASE IF NOT EXISTS lostnfound DEFAULT CHARSET utf8mb4;
USE lostnfound;

CREATE TABLE users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    role        ENUM('student','admin') NOT NULL DEFAULT 'student',
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE items (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    user_id          INT NOT NULL,
    title            VARCHAR(150) NOT NULL,
    category         VARCHAR(50)  NOT NULL,
    description      TEXT         NOT NULL,
    status           ENUM('lost','found') NOT NULL,
    item_date        DATE         NOT NULL,          -- date lost / date found
    location         VARCHAR(150) NOT NULL,          -- last seen / where found
    holding_location VARCHAR(150) DEFAULT NULL,      -- only for 'found' items
    contact_info     VARCHAR(150) NOT NULL,
    image            VARCHAR(255) DEFAULT NULL,
    is_resolved      TINYINT(1)   NOT NULL DEFAULT 0,
    created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX (status), INDEX (category), INDEX (created_at)
) ENGINE=InnoDB;

CREATE TABLE claims (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    item_id     INT NOT NULL,
    user_id     INT NOT NULL,                        -- claimant
    message     TEXT NOT NULL,                       -- proof of ownership
    status      ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY one_claim_per_user (item_id, user_id)
) ENGINE=InnoDB;

CREATE TABLE comments (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    item_id     INT NOT NULL,
    user_id     INT NOT NULL,
    body        VARCHAR(500) NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX (item_id, created_at)
) ENGINE=InnoDB;

-- Seed admin account (password: admin123)
INSERT INTO users (name, email, password, role)
VALUES ('Admin', 'admin@campus.edu', '$2b$10$yC4UFpCq03u4sHfCDN0vMeQaufdYPsdYl..Fkbla1tM8KcR05ZylC', 'admin');

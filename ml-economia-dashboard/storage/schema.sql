CREATE TABLE IF NOT EXISTS entrepreneurships (
  id INT AUTO_INCREMENT PRIMARY KEY,
  business_name VARCHAR(50) NOT NULL,
  owner_name VARCHAR(50) NOT NULL,
  service_category VARCHAR(50) NOT NULL,
  location VARCHAR(50) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  entrepreneurship_id INT NOT NULL,
  product_name VARCHAR(50) NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_products_business (entrepreneurship_id),
  CONSTRAINT fk_products_business
    FOREIGN KEY (entrepreneurship_id) REFERENCES entrepreneurships(id)
    ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS business_metrics (
  id INT AUTO_INCREMENT PRIMARY KEY,
  entrepreneurship_id INT NOT NULL,
  month_label VARCHAR(30) NOT NULL,
  sales_amount DECIMAL(12,2) NOT NULL,
  growth_percent DECIMAL(7,2) NOT NULL DEFAULT 0,
  customers_count INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_metrics_business (entrepreneurship_id),
  CONSTRAINT fk_metrics_business
    FOREIGN KEY (entrepreneurship_id) REFERENCES entrepreneurships(id)
    ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS research_projects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  project_title VARCHAR(120) NOT NULL,
  category VARCHAR(50) NOT NULL,
  status VARCHAR(40) NOT NULL,
  start_date DATE NOT NULL,
  description VARCHAR(500) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS project_photos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  photo_title VARCHAR(100) NOT NULL,
  description VARCHAR(500) NULL,
  image_path VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_project_photos_project (project_id),
  CONSTRAINT fk_project_photos_project
    FOREIGN KEY (project_id) REFERENCES research_projects(id)
    ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS students (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(50) NOT NULL,
  age INT NOT NULL,
  dni CHAR(13) NOT NULL,
  account_number CHAR(11) NOT NULL,
  career VARCHAR(50) NOT NULL,
  email VARCHAR(120) NULL,
  phone VARCHAR(15) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_students_dni (dni),
  UNIQUE KEY uq_students_account (account_number)
);

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(80) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role VARCHAR(40) NOT NULL DEFAULT 'admin',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

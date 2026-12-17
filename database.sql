CREATE DATABASE IF NOT EXISTS food_delivery CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE food_delivery;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  phone VARCHAR(20),
  address TEXT,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE restaurants (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  cuisine VARCHAR(80),
  description TEXT,
  delivery_fee DECIMAL(8,2) NOT NULL DEFAULT 0,
  is_open TINYINT(1) NOT NULL DEFAULT 1
);

CREATE TABLE menu_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  restaurant_id INT NOT NULL,
  name VARCHAR(120) NOT NULL,
  description TEXT,
  price DECIMAL(8,2) NOT NULL,
  is_available TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (restaurant_id) REFERENCES restaurants(id) ON DELETE CASCADE
);

CREATE TABLE orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  restaurant_id INT NOT NULL,
  address TEXT NOT NULL,
  phone VARCHAR(20) NOT NULL,
  note VARCHAR(255),
  payment_method ENUM('cash','card') NOT NULL DEFAULT 'cash',
  subtotal DECIMAL(10,2) NOT NULL,
  delivery_fee DECIMAL(8,2) NOT NULL,
  total DECIMAL(10,2) NOT NULL,
  status ENUM('pending','accepted','preparing','on_the_way','delivered','cancelled') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (restaurant_id) REFERENCES restaurants(id)
);

CREATE TABLE order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  menu_item_id INT NOT NULL,
  name VARCHAR(120) NOT NULL,
  price DECIMAL(8,2) NOT NULL,
  qty INT NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

INSERT INTO restaurants (name, cuisine, description, delivery_fee) VALUES
('Spice Garden', 'Sri Lankan', 'Rice and curry, kottu and hoppers.', 150),
('Napoli Oven', 'Pizza', 'Wood-fired pizzas and pasta.', 200),
('Green Bowl', 'Healthy', 'Salads, wraps and smoothies.', 100);

INSERT INTO menu_items (restaurant_id, name, description, price) VALUES
(1, 'Chicken kottu', 'Chopped roti with chicken and vegetables', 950),
(1, 'Rice and curry', 'Rice with 4 vegetable curries and dhal', 650),
(1, 'Egg hoppers (3)', 'Crispy bowl-shaped pancakes with egg', 450),
(2, 'Margherita', 'Tomato, mozzarella, basil', 1800),
(2, 'Pepperoni', 'Classic pepperoni pizza', 2200),
(2, 'Penne arrabbiata', 'Spicy tomato sauce', 1500),
(3, 'Caesar salad', 'Romaine, croutons, parmesan', 1200),
(3, 'Falafel wrap', 'Falafel, hummus, pickles', 1100),
(3, 'Mango smoothie', 'Fresh mango and yogurt', 600);

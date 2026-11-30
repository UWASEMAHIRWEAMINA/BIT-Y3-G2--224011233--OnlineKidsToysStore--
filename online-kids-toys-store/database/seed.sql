-- Seed data for Online Kids Toys Store System

USE kids_toys_store;

-- Admin user (password: Admin@123)
INSERT INTO users (username, email, password_hash, role) VALUES
('admin', 'admin@kidstoys.com', '$2y$10$v6xcBqZJLGzUBF5Ld4A.le8jOkyIKkaDeOuYW9cBLJyq2UmtSrEjG', 'admin');

-- Customer users (password: Customer@123)
INSERT INTO users (username, email, password_hash, role) VALUES
('john_doe', 'john@example.com', '$2y$10$v6xcBqZJLGzUBF5Ld4A.le8jOkyIKkaDeOuYW9cBLJyq2UmtSrEjG', 'customer'),
('jane_smith', 'jane@example.com', '$2y$10$v6xcBqZJLGzUBF5Ld4A.le8jOkyIKkaDeOuYW9cBLJyq2UmtSrEjG', 'customer');

-- Toys
INSERT INTO toys (name, age_group, price, stock, category) VALUES
('LEGO Classic Bricks', '4-6', 29.99, 50, 'Building Blocks'),
('Remote Control Car', '6-8', 39.99, 30, 'Vehicles'),
('Teddy Bear Plush', '0-3', 19.99, 8, 'Plush Toys'),
('Puzzle 100 Pieces', '4-6', 14.99, 40, 'Puzzles'),
('Doll House Set', '6-8', 49.99, 15, 'Dolls'),
('Wooden Train Set', '2-4', 34.99, 20, 'Vehicles'),
('Art Crayons Box', '4-6', 9.99, 60, 'Art & Craft'),
('Action Figure Hero', '6-8', 24.99, 5, 'Action Figures'),
('Baby Rattle Set', '0-3', 12.99, 45, 'Baby Toys'),
('Science Kit', '8-10', 44.99, 12, 'Educational'),
('Building Blocks 100pc', '2-4', 22.99, 35, 'Building Blocks'),
('Board Game Family', '8-10', 27.99, 18, 'Games');

-- Sample order
INSERT INTO orders (customer_id, total, status) VALUES (2, 49.98, 'pending');
INSERT INTO order_items (order_id, toy_id, quantity, unit_price) VALUES (1, 1, 1, 29.99), (1, 7, 2, 9.99);

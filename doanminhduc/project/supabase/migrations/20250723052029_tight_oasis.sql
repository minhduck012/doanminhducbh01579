-- Database setup for VinFast Car Dealership
-- Run these queries to create the required database structure

CREATE DATABASE IF NOT EXISTS vinfast_dealership;
USE vinfast_dealership;

-- Users table for authentication
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Car models table
CREATE TABLE car_models (
    id INT AUTO_INCREMENT PRIMARY KEY,
    model_name VARCHAR(50) NOT NULL,
    price DECIMAL(12,2) NOT NULL,
    description TEXT,
    image_url VARCHAR(255),
    specifications JSON,
    stock_quantity INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Orders table
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    total_amount DECIMAL(12,2) NOT NULL,
    status ENUM('pending', 'confirmed', 'delivered', 'cancelled') DEFAULT 'pending',
    customer_name VARCHAR(100) NOT NULL,
    customer_email VARCHAR(100) NOT NULL,
    customer_phone VARCHAR(20) NOT NULL,
    delivery_address TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Order items table
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT,
    car_model_id INT,
    quantity INT NOT NULL,
    unit_price DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (car_model_id) REFERENCES car_models(id)
);

-- Contact messages table
CREATE TABLE contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    subject VARCHAR(200),
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Cart items table (for temporary storage)
CREATE TABLE cart_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(255) NOT NULL,
    user_id INT NULL,
    car_model_id INT,
    quantity INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (car_model_id) REFERENCES car_models(id)
);

-- Insert sample VinFast car models
INSERT INTO car_models (model_name, price, description, image_url, specifications, stock_quantity) VALUES
('VF3', 240000000, 'Xe điện nhỏ gọn, phù hợp di chuyển trong thành phố', 'https://vinfasthadong.com.vn/wp-content/uploads/2023/10/vf3-do-thi-ha-noi-hcm-1400x788.jpg', '{"engine": "Electric", "battery": "18.64 kWh", "range": "210 km", "seats": 4}', 10),
('VF5', 458000000, 'SUV điện cỡ nhỏ, thiết kế hiện đại', 'https://tse4.mm.bing.net/th/id/OIP.T4BGVHmOyEiARnVlXEkqaAHaES?r=0&w=800&h=463&rs=1&pid=ImgDetMain&o=7&rm=3', '{"engine": "Electric", "battery": "42.54 kWh", "range": "285 km", "seats": 5}', 15),
('VF6', 620000000, 'SUV điện cỡ trung, sang trọng và tiện nghi', 'https://tse2.mm.bing.net/th/id/OIP.7qwv1Zwhq1KmuD_6hrF9EAHaEK?r=0&w=1920&h=1080&rs=1&pid=ImgDetMain&o=7&rm=3', '{"engine": "Electric", "battery": "64 kWh", "range": "365 km", "seats": 5}', 8),
('VF7', 850000000, 'SUV điện cỡ lớn, mạnh mẽ và bền bỉ', 'https://cdn.motor1.com/images/mgl/xqp2xq/s1/vinfast-vf7.jpg', '{"engine": "Electric", "battery": "75.3 kWh", "range": "450 km", "seats": 7}', 12),
('VF8', 1080000000, 'SUV điện cao cấp, công nghệ tiên tiến', 'https://imgd.aeplcdn.com/664x374/n/cw/ec/171549/vf8-exterior-right-front-three-quarter.jpeg?isig=0&q=80', '{"engine": "Electric", "battery": "89 kWh", "range": "500 km", "seats": 7}', 6),
('VF9', 1340000000, 'SUV điện hạng sang, đẳng cấp vượt trội', 'https://vinamr.com.vn/wp-content/uploads/2023/04/VF9-jpg.webp', '{"engine": "Electric", "battery": "123 kWh", "range": "580 km", "seats": 7}', 4),
('VF e34', 590000000, 'Sedan điện sang trọng, thiết kế Ý', 'https://img.philkotse.com/2024/05/15/WFFKkBCT/e34-2cad_wm.png', '{"engine": "Electric", "battery": "42 kWh", "range": "285 km", "seats": 5}', 8),
('VF Wild', 995000000, 'Bán tải điện đầu tiên của VinFast', 'https://outer-space.co/wp-content/uploads/2024/06/VFWild-render_lores-1024x612.jpg', '{"engine": "Electric", "battery": "90 kWh", "range": "400 km", "seats": 5}', 5),
('Limo Green', 2800000000, 'Limousine điện cao cấp dòng Green', 'https://vinfast-vn.vn/wp-content/uploads/2025/03/limo-green-mau-xam.jpg', '{"engine": "Electric", "battery": "160 kWh", "range": "650 km", "seats": 4}', 3),
('Minio Green', 180000000, 'Xe điện mini thân thiện môi trường', 'https://forum.autodaily.vn/attachments/a1-jpg.7451/', '{"engine": "Electric", "battery": "25 kWh", "range": "180 km", "seats": 4}', 18),
('Herio Green', 850000000, 'SUV điện cao cấp dòng Green', 'https://cdn.xanhsm.com/2025/02/59d2c116-nerio-green-1024x576.jpg', '{"engine": "Electric", "battery": "85 kWh", "range": "480 km", "seats": 7}', 9),
('Nerio Green', 650000000, 'Sedan điện sang trọng dòng Green', 'https://drive.gianhangvn.com/image/vinfast-nerio-green-2785455j33219.jpg', '{"engine": "Electric", "battery": "65 kWh", "range": "420 km", "seats": 5}', 12);

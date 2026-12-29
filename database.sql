-- PrimeEstate Database Schema (v3 — real reference images, expanded sample data)
CREATE DATABASE IF NOT EXISTS primeestate;
USE primeestate;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20),
    password VARCHAR(255) NOT NULL,
    is_admin TINYINT(1) NOT NULL DEFAULT 0,
    role ENUM('Customer','Agent') NOT NULL DEFAULT 'Customer',
    status ENUM('Active','Blocked') NOT NULL DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE properties (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    property_type ENUM('Apartment','Villa','Independent House','Plot','Commercial') NOT NULL,
    listing_type ENUM('Sale','Rent') NOT NULL,
    price DECIMAL(15,2) NOT NULL,
    area_sqft INT,
    bedrooms INT DEFAULT 0,
    bathrooms INT DEFAULT 0,
    city VARCHAR(100) NOT NULL,
    locality VARCHAR(150),
    address VARCHAR(255),
    latitude DECIMAL(10,7) DEFAULT NULL,
    longitude DECIMAL(10,7) DEFAULT NULL,
    image VARCHAR(500) DEFAULT 'default.jpg',
    views INT NOT NULL DEFAULT 0,
    status ENUM('Active','Sold','Inactive') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- NOTE: `image` / property_images.image can hold EITHER a locally uploaded filename
-- (served from assets/uploads/properties/) OR a full https:// URL. The app resolves
-- this automatically via propertyImageSrc() in includes/functions.php. Sample data
-- below uses real, freely-licensed reference photos (Unsplash) hotlinked by URL so
-- listings look like an actual real-estate site out of the box.

CREATE TABLE property_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    property_id INT NOT NULL,
    image VARCHAR(500) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE
);

CREATE TABLE favorites (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    property_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_fav (user_id, property_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE
);

CREATE TABLE inquiries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    property_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(20),
    message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE
);

-- Users
-- Default admin login: admin@primeestate.com / admin123  (CHANGE THIS PASSWORD AFTER FIRST LOGIN)
INSERT INTO users (name, email, phone, password, is_admin, role) VALUES
('Admin', 'admin@primeestate.com', '9999999999', '$2y$10$LSWvJEvLXf7M9dhtqs.vzOOpOKPcKO0vxccdvN7htSOwMRmOpsEZi', 1, 'Agent'),
('Demo Agent', 'agent@primeestate.com', '9998887777', '$2y$10$LSWvJEvLXf7M9dhtqs.vzOOpOKPcKO0vxccdvN7htSOwMRmOpsEZi', 0, 'Agent');

-- Properties (10 listings across 5 Gujarat cities, cover image = first gallery image)
INSERT INTO properties (id, user_id, title, description, property_type, listing_type, price, area_sqft, bedrooms, bathrooms, city, locality, address, latitude, longitude, image) VALUES
(1, 2, '3 BHK Luxury Apartment', 'Spacious 3BHK with modern amenities, close to schools and malls.', 'Apartment', 'Sale', 7500000, 1450, 3, 2, 'Rajkot', 'Kalawad Road', 'Near City Mall, Kalawad Road, Rajkot', 22.2916, 70.7833, 'https://images.unsplash.com/photo-1613490493576-7fde63acd811?w=1200&q=80&auto=format&fit=crop'),
(2, 2, '2 BHK Flat for Rent', 'Well-ventilated 2BHK, semi-furnished, ideal for small families.', 'Apartment', 'Rent', 18000, 950, 2, 2, 'Rajkot', 'University Road', 'University Road, Rajkot', 22.3084, 70.8022, 'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?w=1200&q=80&auto=format&fit=crop'),
(3, 2, 'Independent Villa with Garden', '4BHK independent villa with private garden, pool access and parking.', 'Villa', 'Sale', 15000000, 3200, 4, 4, 'Ahmedabad', 'SG Highway', 'SG Highway, Ahmedabad', 23.0330, 72.5075, 'https://images.unsplash.com/photo-1706808849780-7a04fbac83ef?w=1200&q=80&auto=format&fit=crop'),
(4, 2, 'Commercial Shop Space', 'Prime commercial shop on main road, high footfall area.', 'Commercial', 'Rent', 45000, 600, 0, 1, 'Rajkot', '150 Feet Ring Road', '150 Feet Ring Road, Rajkot', 22.2736, 70.7513, 'https://images.unsplash.com/photo-1590169834934-297bdaa63590?w=1200&q=80&auto=format&fit=crop'),
(5, 2, 'Residential Plot', 'NA plot ready for construction, clear title, close to main road.', 'Plot', 'Sale', 3200000, 2000, 0, 0, 'Rajkot', 'Nana Mava', 'Nana Mava Road, Rajkot', 22.3200, 70.7767, 'https://images.unsplash.com/photo-1587745890135-20db8c79b027?w=1200&q=80&auto=format&fit=crop'),
(6, 2, '4 BHK Penthouse with City View', 'Premium penthouse with panoramic city views and modern interiors.', 'Apartment', 'Sale', 21000000, 2800, 4, 3, 'Surat', 'Vesu', 'Vesu Main Road, Surat', 21.1458, 72.7709, 'https://images.unsplash.com/photo-1627141234469-24711efb373c?w=1200&q=80&auto=format&fit=crop'),
(7, 2, 'Cozy 1 BHK Studio', 'Compact and affordable 1BHK, perfect for students and working professionals.', 'Apartment', 'Rent', 9500, 480, 1, 1, 'Vadodara', 'Alkapuri', 'Alkapuri, Vadodara', 22.3072, 73.1812, 'https://images.unsplash.com/photo-1748063578185-3d68121b11ff?w=1200&q=80&auto=format&fit=crop'),
(8, 2, 'Elegant 5 BHK Bungalow', 'Large independent bungalow with landscaped lawn and servant quarters.', 'Villa', 'Sale', 32000000, 4500, 5, 5, 'Gandhinagar', 'Sector 7', 'Sector 7, Gandhinagar', 23.2156, 72.6369, 'https://images.unsplash.com/photo-1668911494481-1643ee3e1235?w=1200&q=80&auto=format&fit=crop'),
(9, 2, 'Independent House with Parking', '3BHK independent house with private parking and small terrace garden.', 'Independent House', 'Sale', 8900000, 1800, 3, 2, 'Rajkot', 'Mavdi', 'Mavdi Main Road, Rajkot', 22.2779, 70.7897, 'https://images.unsplash.com/photo-1680874261352-ed1ee3d1cf01?w=1200&q=80&auto=format&fit=crop'),
(10, 2, 'Commercial Office Space for Rent', 'Ready-to-move office space, ideal for startups and small businesses.', 'Commercial', 'Rent', 60000, 1200, 0, 2, 'Ahmedabad', 'Prahladnagar', 'Prahladnagar, Ahmedabad', 23.0088, 72.5062, 'https://images.unsplash.com/photo-1670589953882-b94c9cb380f5?w=1200&q=80&auto=format&fit=crop');

-- Property image galleries (3-4 real reference photos per listing)
INSERT INTO property_images (property_id, image, sort_order) VALUES
-- 1: 3 BHK Luxury Apartment
(1, 'https://images.unsplash.com/photo-1613490493576-7fde63acd811?w=1200&q=80&auto=format&fit=crop', 0),
(1, 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?w=1200&q=80&auto=format&fit=crop', 1),
(1, 'https://images.unsplash.com/photo-1583847268964-b28dc8f51f92?w=1200&q=80&auto=format&fit=crop', 2),
(1, 'https://images.unsplash.com/photo-1484154218962-a197022b5858?w=1200&q=80&auto=format&fit=crop', 3),

-- 2: 2 BHK Flat for Rent
(2, 'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?w=1200&q=80&auto=format&fit=crop', 0),
(2, 'https://images.unsplash.com/photo-1502672260266-1c1ef2d93688?w=1200&q=80&auto=format&fit=crop', 1),
(2, 'https://images.unsplash.com/photo-1560448204-e02f11c3d0e2?w=1200&q=80&auto=format&fit=crop', 2),
(2, 'https://images.unsplash.com/photo-1512918728675-ed5a9ecdebfd?w=1200&q=80&auto=format&fit=crop', 3),

-- 3: Independent Villa with Garden
(3, 'https://images.unsplash.com/photo-1706808849780-7a04fbac83ef?w=1200&q=80&auto=format&fit=crop', 0),
(3, 'https://images.unsplash.com/photo-1591474200742-8e512e6f98f8?w=1200&q=80&auto=format&fit=crop', 1),
(3, 'https://images.unsplash.com/photo-1585128792020-803d29415281?w=1200&q=80&auto=format&fit=crop', 2),
(3, 'https://images.unsplash.com/photo-1613575831056-0acd5da8f085?w=1200&q=80&auto=format&fit=crop', 3),

-- 4: Commercial Shop Space
(4, 'https://images.unsplash.com/photo-1590169834934-297bdaa63590?w=1200&q=80&auto=format&fit=crop', 0),
(4, 'https://images.unsplash.com/photo-1628012209120-d9db7abf7eab?w=1200&q=80&auto=format&fit=crop', 1),
(4, 'https://images.unsplash.com/photo-1461175827210-5ceac3e39dd2?w=1200&q=80&auto=format&fit=crop', 2),

-- 5: Residential Plot
(5, 'https://images.unsplash.com/photo-1587745890135-20db8c79b027?w=1200&q=80&auto=format&fit=crop', 0),
(5, 'https://images.unsplash.com/photo-1495107334309-fcf20504a5ab?w=1200&q=80&auto=format&fit=crop', 1),
(5, 'https://images.unsplash.com/photo-1653663786108-21ca52a24171?w=1200&q=80&auto=format&fit=crop', 2),

-- 6: 4 BHK Penthouse with City View
(6, 'https://images.unsplash.com/photo-1627141234469-24711efb373c?w=1200&q=80&auto=format&fit=crop', 0),
(6, 'https://images.unsplash.com/photo-1564078516393-cf04bd966897?w=1200&q=80&auto=format&fit=crop', 1),
(6, 'https://images.unsplash.com/photo-1628592102751-ba83b0314276?w=1200&q=80&auto=format&fit=crop', 2),
(6, 'https://images.unsplash.com/photo-1665249934445-1de680641f50?w=1200&q=80&auto=format&fit=crop', 3),

-- 7: Cozy 1 BHK Studio
(7, 'https://images.unsplash.com/photo-1748063578185-3d68121b11ff?w=1200&q=80&auto=format&fit=crop', 0),
(7, 'https://images.unsplash.com/photo-1586023492125-27b2c045efd7?w=1200&q=80&auto=format&fit=crop', 1),
(7, 'https://images.unsplash.com/photo-1493809842364-78817add7ffb?w=1200&q=80&auto=format&fit=crop', 2),
(7, 'https://images.unsplash.com/photo-1675279200694-8529c73b1fd0?w=1200&q=80&auto=format&fit=crop', 3),

-- 8: Elegant 5 BHK Bungalow
(8, 'https://images.unsplash.com/photo-1668911494481-1643ee3e1235?w=1200&q=80&auto=format&fit=crop', 0),
(8, 'https://images.unsplash.com/photo-1628744448839-a475cc0e90c3?w=1200&q=80&auto=format&fit=crop', 1),
(8, 'https://images.unsplash.com/photo-1612320648993-61c1cd604b71?w=1200&q=80&auto=format&fit=crop', 2),

-- 9: Independent House with Parking
(9, 'https://images.unsplash.com/photo-1680874261352-ed1ee3d1cf01?w=1200&q=80&auto=format&fit=crop', 0),
(9, 'https://images.unsplash.com/photo-1706164971302-e30c0640cc3b?w=1200&q=80&auto=format&fit=crop', 1),
(9, 'https://images.unsplash.com/photo-1585128792020-803d29415281?w=1200&q=80&auto=format&fit=crop', 2),

-- 10: Commercial Office Space for Rent
(10, 'https://images.unsplash.com/photo-1670589953882-b94c9cb380f5?w=1200&q=80&auto=format&fit=crop', 0),
(10, 'https://images.unsplash.com/photo-1628012209120-d9db7abf7eab?w=1200&q=80&auto=format&fit=crop', 1),
(10, 'https://images.unsplash.com/photo-1747854805840-9be7d5e360e6?w=1200&q=80&auto=format&fit=crop', 2);

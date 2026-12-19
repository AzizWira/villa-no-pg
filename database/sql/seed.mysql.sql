SET NAMES utf8mb4;

INSERT IGNORE INTO users (id,name,email,password,role,whatsapp,is_active,created_at,updated_at) VALUES
(1,'Owner N2K','owner@n2k.test','$2y$12$dqDmSi4oeRyz8vLa8cIeRO5cpqXITSsFHfgTyaO/OJuBbWZkKOfbC','owner','6281234567801',1,NOW(),NOW()),
(2,'Admin Rina','rina@n2k.test','$2y$12$Mlj2ZZBswSX7KyXggvyj6.4/Xa5ts1Iulz9IaYv9wFMR.0qwwPqNy','admin','6281234567802',1,NOW(),NOW()),
(3,'Admin Budi','budi@n2k.test','$2y$12$Mlj2ZZBswSX7KyXggvyj6.4/Xa5ts1Iulz9IaYv9wFMR.0qwwPqNy','admin','6281234567803',1,NOW(),NOW()),
(4,'Mitra Contoh','mitra@n2k.test','$2y$12$lFAfGucUUhR9HxfDNK6GveAyG.G00TmgqaHcuzgLLTeMYZ31Lh4om','partner','6281234567804',1,NOW(),NOW());

INSERT IGNORE INTO facilities (id,name,icon,sort_order,created_at,updated_at) VALUES
(1,'Private Pool','pool',1,NOW(),NOW()),(2,'Water Heater','water',2,NOW(),NOW()),(3,'Karaoke','music',3,NOW(),NOW()),
(4,'Dapur Lengkap','kitchen',4,NOW(),NOW()),(5,'Parkir Luas','parking',5,NOW(),NOW()),(6,'Wi-Fi','wifi',6,NOW(),NOW()),
(7,'Smart TV','tv',7,NOW(),NOW()),(8,'Balkon','balcony',8,NOW(),NOW()),(9,'BBQ Area','bbq',9,NOW(),NOW()),(10,'Extra Bed','bed',10,NOW(),NOW());

INSERT IGNORE INTO categories (id,name,slug,description,sort_order,created_at,updated_at) VALUES
(1,'Vila Keluarga','vila-keluarga','Pilihan nyaman untuk liburan keluarga.',1,NOW(),NOW()),
(2,'Vila Rombongan','vila-rombongan','Kapasitas besar untuk komunitas dan keluarga besar.',2,NOW(),NOW()),
(3,'Private Pool','private-pool','Unit dengan kolam renang privat.',3,NOW(),NOW()),
(4,'Dekat Pusat Kota','dekat-pusat-kota','Mudah menjangkau pusat Kota Batu.',4,NOW(),NOW()),
(5,'Connection Villa','connection-villa','Dapat dihubungkan dengan unit terdekat.',5,NOW(),NOW());

INSERT IGNORE INTO destinations (id,name,category,address,latitude,longitude,sort_order,is_active,created_at,updated_at) VALUES
(1,'Alun-Alun Kota Batu','Pusat Kota','Jl. Diponegoro, Sisir, Kota Batu',-7.8712320,112.5267660,1,1,NOW(),NOW()),
(2,'Museum Angkut','Wisata','Jl. Terusan Sultan Agung No.2, Kota Batu',-7.8788240,112.5198890,2,1,NOW(),NOW()),
(3,'Jatim Park 1','Wisata','Jl. Kartika No.2, Kota Batu',-7.8841470,112.5243310,3,1,NOW(),NOW()),
(4,'Batu Night Spectacular','Wisata','Jl. Hayam Wuruk No.1, Oro-Oro Ombo',-7.8967280,112.5348910,4,1,NOW(),NOW()),
(5,'Jatim Park 2','Wisata','Jl. Oro-Oro Ombo No.9, Kota Batu',-7.8884650,112.5298170,5,1,NOW(),NOW());

INSERT IGNORE INTO villas (id,name,slug,short_description,description,capacity,bedrooms,bathrooms,address,province,city,district,village,latitude,longitude,is_connection,connection_notes,video_unit_url,video_route_url,ownership_type,partner_id,status,is_featured,created_at,updated_at) VALUES
(1,'Villa Panorama D34','villa-panorama-d34','Vila keluarga dekat pusat Kota Batu dengan kolam renang privat.','Suasana homy, ruang keluarga luas, dapur lengkap, private pool, karaoke, dan lokasi strategis untuk keluarga maupun rombongan.',15,4,3,'Kawasan Villa Panorama, Kota Batu','Jawa Timur','Kota Batu','Batu','Sisir',-7.8757000,112.5235000,1,'Dapat connection dengan Villa Panorama D35.','https://www.youtube.com/','https://maps.google.com/','n2k',NULL,'active',1,NOW(),NOW()),
(2,'Villa Panorama D35','villa-panorama-d35','Unit connection yang nyaman untuk keluarga besar.','Berada berdampingan dengan D34, cocok dipesan bersama untuk rombongan lebih besar.',12,3,3,'Kawasan Villa Panorama, Kota Batu','Jawa Timur','Kota Batu','Batu','Sisir',-7.8759000,112.5238000,1,'Connection dengan Villa Panorama D34.','https://www.youtube.com/','https://maps.google.com/','n2k',NULL,'active',1,NOW(),NOW()),
(3,'Villa N2K Arjuna','villa-n2k-arjuna','Vila modern dan strategis dekat Museum Angkut.','Desain modern, area parkir luas, water heater, Wi-Fi, dan ruang karaoke.',10,3,2,'Jl. Abdul Gani Atas, Kota Batu','Jawa Timur','Kota Batu','Batu','Ngaglik',-7.8782000,112.5169000,0,'','https://www.youtube.com/','https://maps.google.com/','n2k',NULL,'active',1,NOW(),NOW()),
(4,'Villa N2K Pinus','villa-n2k-pinus','Nuansa sejuk dan homy untuk liburan keluarga.','Vila dengan balkon, dapur lengkap, BBQ area, dan pemandangan pegunungan.',8,3,2,'Jl. Songgoriti, Kota Batu','Jawa Timur','Kota Batu','Batu','Songgokerto',-7.8668000,112.4939000,0,'','https://www.youtube.com/','https://maps.google.com/','partner',4,'active',0,NOW(),NOW()),
(5,'Villa N2K Emerald','villa-n2k-emerald','Unit kapasitas besar dekat BNS dan Jatim Park 2.','Cocok untuk rombongan, private pool, karaoke, parkir luas, dan akses wisata yang mudah.',20,5,4,'Oro-Oro Ombo, Kota Batu','Jawa Timur','Kota Batu','Batu','Oro-Oro Ombo',-7.8925000,112.5324000,0,'','https://www.youtube.com/','https://maps.google.com/','n2k',NULL,'active',1,NOW(),NOW()),
(6,'Villa N2K Garden','villa-n2k-garden','Vila ekonomis dengan halaman luas.','Pilihan terjangkau untuk keluarga kecil, dilengkapi water heater dan dapur.',6,2,2,'Temas, Kota Batu','Jawa Timur','Kota Batu','Batu','Temas',-7.8810000,112.5430000,0,'','','','partner',4,'active',0,NOW(),NOW());

INSERT IGNORE INTO villa_destination_distances (villa_id,destination_id,distance_km,updated_at) VALUES
(1,1,0.61,NOW()),(1,2,0.53,NOW()),(1,3,0.94,NOW()),(1,4,2.65,NOW()),(1,5,1.58,NOW()),
(2,1,0.61,NOW()),(2,2,0.54,NOW()),(2,3,0.92,NOW()),(2,4,2.62,NOW()),(2,5,1.55,NOW()),
(3,1,1.33,NOW()),(3,2,0.34,NOW()),(3,3,1.05,NOW()),(3,4,2.86,NOW()),(3,5,1.82,NOW()),
(4,1,3.65,NOW()),(4,2,3.16,NOW()),(4,3,3.87,NOW()),(4,4,5.61,NOW()),(4,5,4.63,NOW()),
(5,1,2.44,NOW()),(5,2,2.05,NOW()),(5,3,1.29,NOW()),(5,4,0.54,NOW()),(5,5,0.53,NOW()),
(6,1,2.09,NOW()),(6,2,2.56,NOW()),(6,3,2.09,NOW()),(6,4,1.96,NOW()),(6,5,1.67,NOW());

INSERT IGNORE INTO villa_media (villa_id,media_type,path,alt_text,sort_order,is_active,created_at) VALUES
(1,'primary','villas/villa-1.svg','Villa Panorama D34',0,1,NOW()),(1,'banner','villas/villa-1-wide.svg','Villa Panorama D34',0,1,NOW()),
(2,'primary','villas/villa-2.svg','Villa Panorama D35',0,1,NOW()),(2,'banner','villas/villa-2-wide.svg','Villa Panorama D35',0,1,NOW()),
(3,'primary','villas/villa-3.svg','Villa N2K Arjuna',0,1,NOW()),(3,'banner','villas/villa-3-wide.svg','Villa N2K Arjuna',0,1,NOW()),
(4,'primary','villas/villa-4.svg','Villa N2K Pinus',0,1,NOW()),(4,'banner','villas/villa-4-wide.svg','Villa N2K Pinus',0,1,NOW()),
(5,'primary','villas/villa-5.svg','Villa N2K Emerald',0,1,NOW()),(5,'banner','villas/villa-5-wide.svg','Villa N2K Emerald',0,1,NOW()),
(6,'primary','villas/villa-6.svg','Villa N2K Garden',0,1,NOW()),(6,'banner','villas/villa-6-wide.svg','Villa N2K Garden',0,1,NOW());

INSERT IGNORE INTO villa_facilities (villa_id,facility_id) VALUES
(1,1),(1,2),(1,3),(1,4),(1,5),(1,6),(1,7),(1,9),(1,10),
(2,1),(2,2),(2,3),(2,4),(2,5),(2,6),(2,7),(2,10),
(3,2),(3,3),(3,4),(3,5),(3,6),(3,7),(3,8),
(4,2),(4,4),(4,5),(4,6),(4,8),(4,9),
(5,1),(5,2),(5,3),(5,4),(5,5),(5,6),(5,7),(5,9),(5,10),
(6,2),(6,4),(6,5),(6,6),(6,8);

INSERT IGNORE INTO villa_categories (villa_id,category_id) VALUES
(1,1),(1,2),(1,3),(1,4),(1,5),(2,1),(2,3),(2,4),(2,5),(3,1),(3,4),(4,1),(5,2),(5,3),(6,1);

INSERT IGNORE INTO villa_admins (villa_id,user_id,sort_order,created_at) VALUES
(1,1,0,NOW()),(1,2,1,NOW()),(2,2,0,NOW()),(3,2,0,NOW()),(3,3,1,NOW()),(4,3,0,NOW()),(5,1,0,NOW()),(5,2,1,NOW()),(5,3,2,NOW()),(6,3,0,NOW());

INSERT IGNORE INTO unit_connections (id,villa_id,connected_villa_id,notes,is_active,created_at) VALUES
(1,1,2,'Dua unit berdampingan dan dapat digunakan untuk rombongan besar.',1,NOW());

INSERT IGNORE INTO pricing_rules (villa_id,weekday_price,weekend_price,weekend_days_json,updated_at) VALUES
(1,2500000,3000000,'[6]',NOW()),(2,2200000,2700000,'[6]',NOW()),(3,1800000,2200000,'[6]',NOW()),
(4,1500000,1900000,'[6]',NOW()),(5,3500000,4200000,'[6]',NOW()),(6,1100000,1400000,'[6]',NOW());

INSERT IGNORE INTO ota_links (villa_id,platform_name,url,sort_order,is_active,created_at,updated_at) VALUES
(1,'Agoda','https://www.agoda.com/',1,1,NOW(),NOW()),(1,'Traveloka','https://www.traveloka.com/',2,1,NOW(),NOW()),(1,'Tiket.com','https://www.tiket.com/',3,1,NOW(),NOW()),
(3,'Traveloka','https://www.traveloka.com/',1,1,NOW(),NOW()),(5,'Agoda','https://www.agoda.com/',1,1,NOW(),NOW()),(5,'Tiket.com','https://www.tiket.com/',2,1,NOW(),NOW());

INSERT IGNORE INTO reviews (id,villa_id,rating,review_text,reviewer_name,is_anonymous,is_visible,created_at,updated_at) VALUES
(1,1,5,'Lokasinya strategis, vila bersih, dan admin sangat membantu. Cocok untuk keluarga besar.','Dina',0,1,DATE_SUB(NOW(),INTERVAL 12 DAY),NOW()),
(2,3,5,'Karaoke dan water heater berfungsi baik. Akses ke Museum Angkut juga dekat.',NULL,1,1,DATE_SUB(NOW(),INTERVAL 8 DAY),NOW()),
(3,5,4,'Kapasitas besar dan area parkir nyaman untuk rombongan kami.','Rafi',0,1,DATE_SUB(NOW(),INTERVAL 4 DAY),NOW());

INSERT IGNORE INTO site_content (content_key,content_value,updated_by,updated_at) VALUES
('hero_title','Temukan Villa N2K yang Paling Cocok untuk Liburan Anda',1,NOW()),
('hero_subtitle','Satu portal resmi untuk menjelajahi unit, memeriksa harga dan ketersediaan, lalu melanjutkan langsung ke admin N2K.',1,NOW());

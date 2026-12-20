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

INSERT IGNORE INTO site_content (content_key,content_value,updated_by,updated_at) VALUES
('hero_title','Temukan Villa N2K yang Paling Cocok untuk Liburan Anda',1,NOW()),
('hero_subtitle','Satu portal resmi untuk menjelajahi unit, memeriksa harga dan ketersediaan, lalu melanjutkan langsung ke admin N2K.',1,NOW());

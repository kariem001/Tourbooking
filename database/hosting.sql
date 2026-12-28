-- Dùng cho InfinityFree: chọn database trong phpMyAdmin rồi Import file này.
-- Cảnh báo: xoá và tạo lại các bảng.
-- Tourbooking: cấu trúc database. Nhập file này trước, sau đó nhập seed.sql.

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS reviews, bookings, departures, tours, posts, destinations, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(120) NOT NULL,
    display_name  VARCHAR(60)  NULL,
    username      VARCHAR(30)  NULL,
    email         VARCHAR(160) NOT NULL,
    phone         VARCHAR(20)  NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('admin', 'staff', 'customer') NOT NULL DEFAULT 'customer',
    is_active     TINYINT(1)   NOT NULL DEFAULT 1,
    failed_logins TINYINT UNSIGNED NOT NULL DEFAULT 0,
    locked_until  DATETIME     NULL,
    last_login_at DATETIME     NULL,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role (role)
) ENGINE = InnoDB;

CREATE TABLE destinations (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(120) NOT NULL,
    slug        VARCHAR(140) NOT NULL,
    region      ENUM('bac', 'trung', 'nam') NOT NULL,
    summary     VARCHAR(255) NOT NULL,
    description TEXT NULL,
    image       VARCHAR(80) NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_destinations_slug (slug),
    KEY idx_destinations_region (region)
) ENGINE = InnoDB;

CREATE TABLE tours (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    destination_id  INT UNSIGNED NOT NULL,
    title           VARCHAR(180) NOT NULL,
    slug            VARCHAR(200) NOT NULL,
    summary         VARCHAR(300) NOT NULL,
    itinerary       TEXT NULL,
    includes        TEXT NULL,
    excludes        TEXT NULL,
    duration_days   TINYINT UNSIGNED NOT NULL DEFAULT 1,
    duration_nights TINYINT UNSIGNED NOT NULL DEFAULT 0,
    price_adult     INT UNSIGNED NOT NULL,
    price_child     INT UNSIGNED NOT NULL DEFAULT 0,
    transport       VARCHAR(80) NULL,
    image           VARCHAR(80) NULL,
    is_featured     TINYINT(1) NOT NULL DEFAULT 0,
    status          ENUM('draft', 'published') NOT NULL DEFAULT 'draft',
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_tours_slug (slug),
    KEY idx_tours_status (status, is_featured),
    CONSTRAINT fk_tours_destination FOREIGN KEY (destination_id) REFERENCES destinations (id) ON DELETE RESTRICT
) ENGINE = InnoDB;

CREATE TABLE departures (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    tour_id     INT UNSIGNED NOT NULL,
    depart_date DATE NOT NULL,
    seats_total SMALLINT UNSIGNED NOT NULL DEFAULT 16,
    UNIQUE KEY uq_departure_tour_date (tour_id, depart_date),
    KEY idx_departures_date (depart_date),
    CONSTRAINT fk_departures_tour FOREIGN KEY (tour_id) REFERENCES tours (id) ON DELETE CASCADE
) ENGINE = InnoDB;

CREATE TABLE bookings (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    code          VARCHAR(20) NOT NULL,
    user_id       INT UNSIGNED NOT NULL,
    departure_id  INT UNSIGNED NOT NULL,
    adults        TINYINT UNSIGNED NOT NULL,
    children      TINYINT UNSIGNED NOT NULL DEFAULT 0,
    contact_name  VARCHAR(120) NOT NULL,
    contact_phone VARCHAR(20)  NOT NULL,
    contact_email VARCHAR(160) NOT NULL,
    note          VARCHAR(500) NULL,
    total_price   INT UNSIGNED NOT NULL,
    status        ENUM('pending', 'confirmed', 'cancelled', 'completed') NOT NULL DEFAULT 'pending',
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_bookings_code (code),
    KEY idx_bookings_user (user_id),
    KEY idx_bookings_departure (departure_id, status),
    KEY idx_bookings_status (status, created_at),
    CONSTRAINT fk_bookings_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE RESTRICT,
    CONSTRAINT fk_bookings_departure FOREIGN KEY (departure_id) REFERENCES departures (id) ON DELETE RESTRICT
) ENGINE = InnoDB;

CREATE TABLE reviews (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    tour_id    INT UNSIGNED NOT NULL,
    user_id    INT UNSIGNED NOT NULL,
    rating     TINYINT UNSIGNED NOT NULL,
    comment    VARCHAR(1000) NOT NULL,
    status     ENUM('pending', 'approved', 'hidden') NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_review_once (tour_id, user_id),
    KEY idx_reviews_status (status, created_at),
    CONSTRAINT fk_reviews_tour FOREIGN KEY (tour_id) REFERENCES tours (id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE = InnoDB;

CREATE TABLE posts (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    author_id    INT UNSIGNED NOT NULL,
    title        VARCHAR(180) NOT NULL,
    slug         VARCHAR(200) NOT NULL,
    excerpt      VARCHAR(300) NOT NULL,
    content      MEDIUMTEXT NOT NULL,
    image        VARCHAR(80) NULL,
    status       ENUM('draft', 'published') NOT NULL DEFAULT 'draft',
    published_at DATETIME NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_posts_slug (slug),
    KEY idx_posts_status (status, published_at),
    CONSTRAINT fk_posts_author FOREIGN KEY (author_id) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE = InnoDB;

-- Tourbooking: dữ liệu mẫu. Ngày khởi hành tính theo ngày nhập, nên luôn nằm trong tương lai.
-- Không có tài khoản quản trị trong file này: tạo trực tiếp trên database (xem README).
-- Tài khoản mẫu:
--   staff@tourbooking.example  / Staff@123   (nhân viên)
--   lan@tourbooking.example    / Khach@123   (khách hàng)
--   minh@tourbooking.example   / Khach@123   (khách hàng)
SET NAMES utf8mb4;

INSERT INTO users (id, full_name, email, phone, password_hash, role) VALUES
(2, 'Trần Thị Nhân Viên', 'staff@tourbooking.example', '0900000002', '$2y$10$8svnW9W432ppcd.R7PMeBuFgCpzq/Bx1xRNDmoUn63XfbD1jDTEAS', 'staff'),
(3, 'Lê Thị Lan', 'lan@tourbooking.example', '0912345678', '$2y$10$iWDXb2iFJ35WDAczbMlV4.ttP/5I3SWEaKIW9Ews7Y4fp41EBAvt6', 'customer'),
(4, 'Phạm Quang Minh', 'minh@tourbooking.example', '0987654321', '$2y$10$iWDXb2iFJ35WDAczbMlV4.ttP/5I3SWEaKIW9Ews7Y4fp41EBAvt6', 'customer');

INSERT INTO destinations (id, name, slug, region, summary, description) VALUES
(1, 'Hà Giang', 'ha-giang', 'bac', 'Cao nguyên đá, đèo Mã Pí Lèng và mùa hoa tam giác mạch.',
 'Hà Giang là tỉnh cực Bắc của Việt Nam, nổi tiếng với cung đường vòng qua Quản Bạ, Yên Minh, Đồng Văn, Mèo Vạc.\n\nĐẹp nhất từ tháng 9 đến tháng 11 khi lúa chín và hoa tam giác mạch nở. Đường đèo nhiều cua gấp, nên đi xe có tài xế quen đường.'),
(2, 'Sa Pa', 'sa-pa', 'bac', 'Ruộng bậc thang Mường Hoa, bản làng người H''Mông và đỉnh Fansipan.',
 'Sa Pa nằm ở độ cao khoảng 1.500 m, khí hậu mát quanh năm và có sương mù dày vào mùa đông.\n\nMùa lúa chín (tháng 9 đến đầu tháng 10) và mùa mây (tháng 12 đến tháng 2) là hai thời điểm đáng đi nhất.'),
(3, 'Huế', 'hue', 'trung', 'Kinh thành triều Nguyễn, lăng tẩm, sông Hương và ẩm thực cung đình.',
 'Huế là cố đô của Việt Nam thời nhà Nguyễn. Quần thể di tích gồm Đại Nội, chùa Thiên Mụ và các lăng Khải Định, Tự Đức, Minh Mạng.\n\nNên dành ít nhất hai ngày để đi chậm, tránh các tháng mưa dài từ cuối thu đến đầu đông.'),
(4, 'Đà Nẵng - Hội An', 'da-nang-hoi-an', 'trung', 'Biển Mỹ Khê, Bà Nà Hills và phố cổ Hội An lên đèn.',
 'Đà Nẵng và Hội An cách nhau khoảng 30 km, đi lại thuận tiện bằng ô tô hoặc xe máy.\n\nMùa biển đẹp từ tháng 3 đến tháng 8. Phố cổ Hội An đông nhất vào đêm rằm âm lịch, nên đặt phòng sớm.'),
(5, 'Đà Lạt', 'da-lat', 'nam', 'Thành phố ngàn thông, đồi chè Cầu Đất và những quán cà phê trên đồi.',
 'Đà Lạt ở độ cao khoảng 1.500 m, ban ngày mát, ban đêm lạnh nên cần mang áo khoác mỏng.\n\nMùa khô từ tháng 11 đến tháng 4 ít mưa, thích hợp đi chơi ngoài trời và săn mây ở Cầu Đất.'),
(6, 'Phú Quốc', 'phu-quoc', 'nam', 'Đảo ngọc với bãi Sao, rừng nguyên sinh và hoàng hôn Sunset Sanato.',
 'Phú Quốc là đảo lớn nhất Việt Nam, bay thẳng từ Hà Nội và TP. Hồ Chí Minh.\n\nMùa khô từ tháng 11 đến tháng 4 biển lặng và trong. Từ tháng 6 đến tháng 9 có mưa nhiều, một số tuyến cano có thể bị hoãn vì thời tiết.');

INSERT INTO tours (id, destination_id, title, slug, summary, itinerary, includes, excludes, duration_days, duration_nights, price_adult, price_child, transport, is_featured, status) VALUES
(1, 1, 'Hà Giang 3 ngày 2 đêm: vòng cung Đồng Văn', 'ha-giang-3-ngay-2-dem-vong-cung-dong-van',
 'Đi xe limousine từ Hà Nội, qua cổng trời Quản Bạ, đèo Mã Pí Lèng và sông Nho Quế.',
 'Hà Nội - Quản Bạ - Yên Minh | Xuất phát 6:30 từ Hà Nội, ăn trưa tại thành phố Hà Giang, dừng cổng trời Quản Bạ và rừng thông Yên Minh. Nhận phòng homestay nghỉ đêm.\nYên Minh - Đồng Văn - Mã Pí Lèng | Tham quan dinh Vua Mèo, phố cổ Đồng Văn, chụp ảnh tại đèo Mã Pí Lèng. Ngủ đêm tại Mèo Vạc.\nMèo Vạc - sông Nho Quế - Hà Nội | Đi thuyền trên sông Nho Quế, ăn trưa rồi về Hà Nội, dự kiến tới nơi 20:00.',
 'Xe limousine 9 chỗ suốt tuyến\n2 đêm homestay phòng chung 4 người\n5 bữa ăn theo chương trình\nVé tham quan dinh Vua Mèo và thuyền sông Nho Quế\nHướng dẫn viên đi cùng',
 'Đồ uống ngoài bữa ăn\nChi phí cá nhân\nPhụ thu phòng riêng',
 3, 2, 2890000, 2090000, 'Xe limousine 9 chỗ', 1, 'published'),
(2, 2, 'Sa Pa 2 ngày 1 đêm: Mường Hoa và bản Cát Cát', 'sa-pa-2-ngay-1-dem-muong-hoa-ban-cat-cat',
 'Xe giường nằm từ Hà Nội, đi bộ qua ruộng bậc thang và bản làng.',
 'Hà Nội - Sa Pa - Cát Cát | Đến Sa Pa buổi sáng, ăn sáng, tham quan bản Cát Cát và thác Tiên Sa. Nhận phòng khách sạn.\nMường Hoa - Hà Nội | Đi bộ thung lũng Mường Hoa khoảng 8 km, ăn trưa rồi trở về Hà Nội.',
 'Xe giường nằm khứ hồi\n1 đêm khách sạn 3 sao\n3 bữa ăn\nHướng dẫn viên địa phương',
 'Vé cáp treo Fansipan\nĐồ uống\nChi phí cá nhân',
 2, 1, 1690000, 1190000, 'Xe giường nằm', 1, 'published'),
(3, 3, 'Huế 3 ngày 2 đêm: di sản và ẩm thực cung đình', 'hue-3-ngay-2-dem-di-san-va-am-thuc-cung-dinh',
 'Đại Nội, lăng Khải Định, chùa Thiên Mụ và một bữa tối cơm cung đình.',
 'Đại Nội và chùa Thiên Mụ | Buổi sáng tham quan Đại Nội, chiều đi thuyền rồng trên sông Hương tới chùa Thiên Mụ.\nLăng Khải Định và lăng Tự Đức | Đi xe tới hai lăng tẩm, tối dùng cơm cung đình.\nChợ Đông Ba - kết thúc | Mua đặc sản tại chợ Đông Ba, ra sân bay hoặc ga Huế.',
 '2 đêm khách sạn trung tâm\nVé tham quan các di tích\nThuyền rồng sông Hương\nBữa tối cơm cung đình',
 'Vé máy bay hoặc tàu đến Huế\nĐồ uống\nChi phí cá nhân',
 3, 2, 3250000, 2250000, 'Xe du lịch 16 chỗ', 0, 'published'),
(4, 4, 'Đà Nẵng - Hội An 4 ngày 3 đêm', 'da-nang-hoi-an-4-ngay-3-dem',
 'Bà Nà Hills, bán đảo Sơn Trà, biển Mỹ Khê và một đêm thả đèn ở phố cổ Hội An.',
 'Đón sân bay - biển Mỹ Khê | Nhận phòng, tự do tắm biển, tối ăn hải sản.\nBà Nà Hills | Đi cáp treo, cầu Vàng, làng Pháp. Ăn trưa buffet trên núi.\nSơn Trà - Hội An | Chùa Linh Ứng, chiều về phố cổ Hội An, thả đèn hoa đăng.\nHội An - tiễn sân bay | Tự do mua sắm, ra sân bay Đà Nẵng.',
 'Đón tiễn sân bay\n3 đêm khách sạn 4 sao gần biển\nVé cáp treo Bà Nà\nBữa sáng hằng ngày và 4 bữa chính\nHướng dẫn viên',
 'Vé máy bay\nĐồ uống\nChi phí cá nhân',
 4, 3, 5490000, 3990000, 'Xe du lịch 29 chỗ', 1, 'published'),
(5, 5, 'Đà Lạt 3 ngày 2 đêm: săn mây Cầu Đất', 'da-lat-3-ngay-2-dem-san-may-cau-dat',
 'Đồi chè Cầu Đất lúc bình minh, thung lũng Tình Yêu và chợ đêm Đà Lạt.',
 'TP. Hồ Chí Minh - Đà Lạt | Khởi hành 5:30, dừng ăn sáng ở Bảo Lộc, chiều tham quan thác Datanla.\nCầu Đất - Langbiang | Dậy sớm săn mây tại đồi chè Cầu Đất, chiều lên núi Langbiang.\nĐà Lạt - TP. Hồ Chí Minh | Tham quan nhà thờ Con Gà, mua đặc sản rồi về lại thành phố.',
 'Xe limousine 2 chiều\n2 đêm khách sạn trung tâm\n5 bữa ăn\nVé tham quan các điểm trong chương trình',
 'Đồ uống\nChi phí cá nhân\nXe jeep lên Langbiang',
 3, 2, 2450000, 1750000, 'Xe limousine 11 chỗ', 0, 'published'),
(6, 6, 'Phú Quốc 3 ngày 2 đêm: bãi Sao và cano 4 đảo', 'phu-quoc-3-ngay-2-dem-bai-sao-va-cano-4-dao',
 'Cano qua các đảo phía Nam, lặn ngắm san hô và nghỉ tại resort gần Dương Đông.',
 'Đón sân bay - Dương Đông | Nhận phòng, tối ra chợ đêm Dinh Cậu.\nCano 4 đảo | Lặn ngắm san hô, câu cá, ăn trưa trên đảo, chiều tắm biển bãi Sao.\nVinWonders - tiễn sân bay | Tự do mua sắm nước mắm, tiêu, ra sân bay.',
 'Đón tiễn sân bay\n2 đêm resort 4 sao\nCano 4 đảo và đồ lặn\nBữa sáng hằng ngày và 3 bữa chính',
 'Vé máy bay\nVé vui chơi\nChi phí cá nhân',
 3, 2, 4790000, 3390000, 'Cano và xe du lịch', 0, 'draft');

INSERT INTO departures (tour_id, depart_date, seats_total) VALUES
(1, DATE_ADD(CURDATE(), INTERVAL 7 DAY), 9),
(1, DATE_ADD(CURDATE(), INTERVAL 21 DAY), 9),
(1, DATE_ADD(CURDATE(), INTERVAL 42 DAY), 9),
(2, DATE_ADD(CURDATE(), INTERVAL 5 DAY), 16),
(2, DATE_ADD(CURDATE(), INTERVAL 19 DAY), 16),
(3, DATE_ADD(CURDATE(), INTERVAL 14 DAY), 16),
(3, DATE_ADD(CURDATE(), INTERVAL 35 DAY), 16),
(4, DATE_ADD(CURDATE(), INTERVAL 10 DAY), 25),
(4, DATE_ADD(CURDATE(), INTERVAL 30 DAY), 25),
(5, DATE_ADD(CURDATE(), INTERVAL 3 DAY), 11),
(5, DATE_ADD(CURDATE(), INTERVAL 24 DAY), 11),
-- chuyến đã đi, dùng cho các đơn hoàn thành và đánh giá
(1, DATE_SUB(CURDATE(), INTERVAL 40 DAY), 9),
(3, DATE_SUB(CURDATE(), INTERVAL 25 DAY), 16),
(5, DATE_SUB(CURDATE(), INTERVAL 15 DAY), 11);

-- Đơn đặt tour. departure_id theo thứ tự thêm ở trên (1..14).
INSERT INTO bookings (code, user_id, departure_id, adults, children, contact_name, contact_phone, contact_email, note, total_price, status, created_at) VALUES
('TB-DEMO-0001', 3, 12, 2, 0, 'Lê Thị Lan', '0912345678', 'lan@tourbooking.example', NULL, 5780000, 'completed', DATE_SUB(NOW(), INTERVAL 55 DAY)),
('TB-DEMO-0002', 4, 13, 2, 1, 'Phạm Quang Minh', '0987654321', 'minh@tourbooking.example', 'Có một bé 6 tuổi', 8750000, 'completed', DATE_SUB(NOW(), INTERVAL 40 DAY)),
('TB-DEMO-0003', 3, 14, 3, 0, 'Lê Thị Lan', '0912345678', 'lan@tourbooking.example', NULL, 7350000, 'completed', DATE_SUB(NOW(), INTERVAL 30 DAY)),
('TB-DEMO-0004', 4, 1, 2, 0, 'Phạm Quang Minh', '0987654321', 'minh@tourbooking.example', 'Ăn chay một người', 5780000, 'pending', DATE_SUB(NOW(), INTERVAL 2 DAY)),
('TB-DEMO-0005', 3, 4, 2, 1, 'Lê Thị Lan', '0912345678', 'lan@tourbooking.example', NULL, 4570000, 'confirmed', DATE_SUB(NOW(), INTERVAL 4 DAY)),
('TB-DEMO-0006', 4, 8, 4, 0, 'Phạm Quang Minh', '0987654321', 'minh@tourbooking.example', NULL, 21960000, 'confirmed', DATE_SUB(NOW(), INTERVAL 6 DAY)),
('TB-DEMO-0007', 3, 10, 2, 0, 'Lê Thị Lan', '0912345678', 'lan@tourbooking.example', NULL, 4900000, 'cancelled', DATE_SUB(NOW(), INTERVAL 8 DAY));

INSERT INTO reviews (tour_id, user_id, rating, comment, status, created_at) VALUES
(1, 3, 5, 'Cung đường đẹp, tài xế lái chắc tay qua đèo Mã Pí Lèng. Homestay sạch, bữa tối ngon. Lịch trình hơi dày nhưng đáng đi.', 'approved', DATE_SUB(NOW(), INTERVAL 35 DAY)),
(3, 4, 4, 'Đại Nội đi sáng sớm rất vắng và mát. Bữa cơm cung đình ngon nhưng phần hơi ít so với giá. Hướng dẫn viên nhiệt tình.', 'approved', DATE_SUB(NOW(), INTERVAL 20 DAY)),
(5, 3, 5, 'Dậy lúc 4 giờ để săn mây ở Cầu Đất rất đáng, trời quang nên lên hình đẹp. Xe đón trả đúng giờ.', 'pending', DATE_SUB(NOW(), INTERVAL 3 DAY));

INSERT INTO posts (author_id, title, slug, excerpt, content, status, published_at) VALUES
(2, 'Đi Hà Giang tháng nào đẹp nhất?', 'di-ha-giang-thang-nao-dep-nhat',
 'Mỗi mùa ở Hà Giang có một vẻ riêng, nhưng cuối thu là thời điểm nhiều người chọn nhất. Đây là so sánh ngắn để bạn chọn ngày đi.',
 'Tháng 9 đến tháng 11 là mùa lúa chín và hoa tam giác mạch, đường khô nên di chuyển thuận lợi. Đây cũng là mùa đông khách nhất, bạn nên đặt tour trước ít nhất ba tuần.\n\nTháng 3 đến tháng 5 là mùa hoa đào, hoa lê nở dọc đường. Thời tiết mát, ít khách hơn mùa thu.\n\nTháng 6 đến tháng 8 có mưa lớn, đường đèo dễ sạt lở. Nếu buộc phải đi mùa này, hãy chọn tour có xe và tài xế quen đường, và theo dõi dự báo trước ngày đi.',
 'published', DATE_SUB(NOW(), INTERVAL 12 DAY)),
(2, 'Chuẩn bị hành lý cho chuyến đi vùng núi', 'chuan-bi-hanh-ly-cho-chuyen-di-vung-nui',
 'Danh sách đồ cần mang khi đi Hà Giang, Sa Pa hoặc Đà Lạt: nhẹ, đủ ấm và không thừa.',
 'Vùng núi lạnh vào sáng sớm và tối, nhưng giữa trưa có thể nắng. Mặc theo lớp: áo thun, áo giữ nhiệt mỏng, áo khoác chắn gió.\n\nGiày có đế bám tốt quan trọng hơn giày đẹp. Mang thêm một đôi tất khô và túi nilon đựng đồ ướt.\n\nThuốc cá nhân, sạc dự phòng và bản sao giấy tờ tùy thân nên để trong túi xách tay, không bỏ vào vali gửi.',
 'published', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(2, 'Kinh nghiệm ăn uống ở Huế', 'kinh-nghiem-an-uong-o-hue',
 'Bún bò, bánh bèo, nem lụi: những món nên thử và khung giờ ăn hợp lý.',
 'Huế ăn sớm. Nhiều quán bún bò đóng cửa trước 10 giờ sáng, nên tới sớm nếu muốn đủ món.\n\nBánh bèo, nậm, lọc ăn nhẹ nên gọi chung một đĩa mẫu để thử nhiều loại. Nem lụi ăn kèm bánh tráng và rau sống, tối ăn hợp hơn.',
 'draft', NULL);

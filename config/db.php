<?php
// ZAMSTAY - Database Configuration & Initialization
// Supports MySQL (XAMPP / Production) with automatic SQLite fallback for local CLI testing.

define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'zamstay');

function getDBConnection() {
    static $pdo = null;
    
    if ($pdo !== null) {
        return $pdo;
    }

    // 1. Try MySQL Connection First
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        repairLegacyDemoPasswords($pdo);
        return $pdo;
    } catch (PDOException $e) {
        // MySQL connection failed - fallback to SQLite
    }

    // 2. SQLite Fallback for Local Dev / Testing
    try {
        $dbPath = __DIR__ . '/../zamstay.sqlite';
        $isNewDB = !file_exists($dbPath);
        
        $pdo = new PDO("sqlite:" . $dbPath);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        if ($isNewDB) {
            initSQLiteSchema($pdo);
        }

        repairLegacyDemoPasswords($pdo);

        return $pdo;
    } catch (PDOException $e) {
        die("<div style='font-family:sans-serif; padding:2rem; color:#e11d48; text-align:center;'>
                <h2>Database Connection Failed</h2>
                <p>" . htmlspecialchars($e->getMessage()) . "</p>
             </div>");
    }
}

function repairLegacyDemoPasswords($pdo) {
    // Old demo database exports used a placeholder bcrypt value that cannot authenticate.
    $legacyHash = '$2y$10$e0MYzXyjpJS7Pd0RVvHwHe1n6Nl7C8C56rGj0J7Z4m30q1r23s456';
    $validHash = password_hash('Password123!', PASSWORD_BCRYPT);
    $stmt = $pdo->prepare('UPDATE users SET password = :valid_hash WHERE password = :legacy_hash');
    $stmt->execute([':valid_hash' => $validHash, ':legacy_hash' => $legacyHash]);
}

function ensurePasswordResetTable($pdo) {
    $idColumn = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite'
        ? 'INTEGER PRIMARY KEY AUTOINCREMENT'
        : 'INT AUTO_INCREMENT PRIMARY KEY';
    $pdo->exec("CREATE TABLE IF NOT EXISTS password_resets (
        id {$idColumn},
        user_id INTEGER NOT NULL,
        token_hash VARCHAR(64) NOT NULL UNIQUE,
        expires_at DATETIME NOT NULL,
        used_at DATETIME DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
}

function initSQLiteSchema($pdo) {
    // Schema DDL for SQLite fallback
    $schema = "
    CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        full_name TEXT NOT NULL,
        email TEXT NOT NULL UNIQUE,
        password TEXT NOT NULL,
        role TEXT NOT NULL DEFAULT 'student',
        phone TEXT DEFAULT NULL,
        university TEXT DEFAULT NULL,
        avatar TEXT DEFAULT NULL,
        is_verified INTEGER DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS boarding_houses (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        owner_id INTEGER NOT NULL,
        title TEXT NOT NULL,
        description TEXT NOT NULL,
        university TEXT NOT NULL,
        location_address TEXT NOT NULL,
        price_per_month REAL NOT NULL,
        deposit_amount REAL NOT NULL DEFAULT 0.00,
        room_types TEXT NOT NULL DEFAULT 'Single, Shared',
        gender_preference TEXT DEFAULT 'Co-ed',
        distance_to_campus TEXT DEFAULT '10 mins walk',
        amenities TEXT DEFAULT NULL,
        status TEXT DEFAULT 'approved',
        is_featured INTEGER DEFAULT 0,
        views_count INTEGER DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
    );

    CREATE TABLE IF NOT EXISTS house_images (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        house_id INTEGER NOT NULL,
        image_url TEXT NOT NULL,
        is_primary INTEGER DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (house_id) REFERENCES boarding_houses(id) ON DELETE CASCADE
    );

    CREATE TABLE IF NOT EXISTS reviews (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        house_id INTEGER NOT NULL,
        student_id INTEGER NOT NULL,
        rating INTEGER NOT NULL,
        comment TEXT NOT NULL,
        status TEXT DEFAULT 'published',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (house_id) REFERENCES boarding_houses(id) ON DELETE CASCADE,
        FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
    );

    CREATE TABLE IF NOT EXISTS bookings (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        house_id INTEGER NOT NULL,
        student_id INTEGER NOT NULL,
        room_type TEXT NOT NULL,
        move_in_date DATE NOT NULL,
        status TEXT DEFAULT 'pending',
        notes TEXT DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (house_id) REFERENCES boarding_houses(id) ON DELETE CASCADE,
        FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
    );

    CREATE TABLE IF NOT EXISTS verification_requests (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        document_type TEXT NOT NULL,
        document_url TEXT NOT NULL,
        status TEXT DEFAULT 'pending',
        admin_notes TEXT DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    );

    CREATE TABLE IF NOT EXISTS reports (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        reporter_id INTEGER NOT NULL,
        target_type TEXT NOT NULL,
        target_id INTEGER NOT NULL,
        reason TEXT NOT NULL,
        details TEXT DEFAULT NULL,
        status TEXT DEFAULT 'pending',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE CASCADE
    );

    CREATE TABLE IF NOT EXISTS messages (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        sender_id INTEGER NOT NULL,
        receiver_id INTEGER NOT NULL,
        house_id INTEGER DEFAULT NULL,
        message TEXT NOT NULL,
        is_read INTEGER DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
    );

    CREATE TABLE IF NOT EXISTS login_logs (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        ip_address TEXT DEFAULT '127.0.0.1',
        user_agent TEXT DEFAULT NULL,
        login_time DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    );
    ";

    $pdo->exec($schema);

    // Default Seed Password: 'Password123!'
    $passHash = password_hash('Password123!', PASSWORD_BCRYPT);

    // Seed Data
    $seedUsers = "
    INSERT INTO users (id, full_name, email, password, role, phone, university, is_verified) VALUES
    (1, 'System Administrator', 'admin@zamstay.co.zm', '$passHash', 'admin', '+260 971 000 000', 'University of Zambia', 1),
    (2, 'Chipo Banda', 'student@unza.zm', '$passHash', 'student', '+260 977 123 456', 'University of Zambia (UNZA)', 1),
    (3, 'Mutale Mulenga', 'owner@zamstay.co.zm', '$passHash', 'owner', '+260 966 987 654', 'Copperbelt University (CBU)', 1),
    (4, 'Thabo Phiri', 'thabo@student.cbu.zm', '$passHash', 'student', '+260 955 444 333', 'Copperbelt University (CBU)', 0),
    (5, 'Grace Tembo', 'grace@landlord.co.zm', '$passHash', 'owner', '+260 978 555 777', 'Mulungushi University', 1);
    ";
    $pdo->exec($seedUsers);

    $seedHouses = "
    INSERT INTO boarding_houses (id, owner_id, title, description, university, location_address, price_per_month, deposit_amount, room_types, gender_preference, distance_to_campus, amenities, status, is_featured, views_count) VALUES
    (1, 3, 'Kalingalinga Executive Student Haven', 'Modern fully tiled student accommodation located 5 minutes from UNZA Great East Gate. Includes uninterrupted solar backup system, fast Fiber WiFi, 24/7 guarded gate, and private study desk.', 'University of Zambia (UNZA)', 'Plot 452 Kalingalinga Road, Great East Campus Area, Lusaka', 2200.00, 1000.00, 'Single Room, 2-Bedspace', 'Co-ed', '5 mins walk', 'Solar Power, WiFi Internet, 24/7 Security, Borehole Water, Laundry Area, Kitchen Access', 'approved', 1, 142),
    (2, 3, 'Riverside Elite Hostels', 'Secure female student hostel near CBU main campus gate. Features self-contained single rooms, individual study lights, electric fence, and daily common area cleaning service.', 'Copperbelt University (CBU)', '12 Riverside Drive, Nkana West, Kitwe', 1850.00, 900.00, 'Self-Contained Single, Double Room', 'Female Only', '8 mins walk', 'Electric Fence, Water Tank, Solar Lighting, Study Desk, Fitted Wardrobe', 'approved', 1, 98),
    (3, 5, 'Kabwe City Scholar Village', 'Spacious boarding house close to Mulungushi Town Campus. Peaceful atmosphere ideal for serious study with shaded gardens and shared fully equipped kitchen.', 'Mulungushi University', '34 Great North Road, Town Campus Vicinity, Kabwe', 1400.00, 700.00, '2-Bedspace, 4-Bedspace Shared', 'Co-ed', '12 mins walk', 'Borehole Water, Kitchen Stove, Refrigerator, DSTV Lounge, Caretaker Onsite', 'approved', 0, 64),
    (4, 3, 'Munali Heights Student Lodge', 'Brand new student residence featuring high speed Starlink internet, continuous running hot water, solar backup, and individual study booths.', 'University of Zambia (UNZA)', 'Plot 109 Munali Access Road, Lusaka', 2600.00, 1300.00, 'Executive Single Room', 'Co-ed', '10 mins walk', 'Starlink WiFi, Solar Backup, Hot Shower, CCTV Cameras, Microwave', 'approved', 1, 210),
    (5, 5, 'LMMU Medical Scholars Residency', 'Quiet, ultra-clean boarding house tailored for medical students near Levy Mwanawasa Hospital and LMMU campus.', 'Levy Mwanawasa Medical University (LMMU)', 'Chainama Area, off Great East Rd, Lusaka', 2100.00, 1000.00, 'Single, Shared 2-Bedspace', 'Female Only', '6 mins walk', 'Quiet Environment, Generator Backup, Security Guard, Prepaid Electric Meter', 'approved', 0, 45),
    (6, 3, 'Apex View Luxury Hostels', 'Modern apartments with individual kitchenettes and study nooks for Apex Medical University students.', 'Lusaka Apex Medical University', 'Kasama Road, Lilayi, Lusaka', 2400.00, 1200.00, 'Self-Contained Studio', 'Co-ed', '4 mins walk', 'Self-Contained Kitchenette, Solar Power, WiFi, Gated Parking', 'pending', 0, 12);
    ";
    $pdo->exec($seedHouses);

    $seedImages = "
    INSERT INTO house_images (id, house_id, image_url, is_primary) VALUES
    (1, 1, 'assets/img/house1_main.jpg', 1),
    (2, 2, 'assets/img/house2_main.jpg', 1),
    (3, 3, 'assets/img/house3_main.jpg', 1),
    (4, 4, 'assets/img/house4_main.jpg', 1),
    (5, 5, 'assets/img/house5_main.jpg', 1),
    (6, 6, 'assets/img/house6_main.jpg', 1);
    ";
    $pdo->exec($seedImages);

    $seedReviews = "
    INSERT INTO reviews (id, house_id, student_id, rating, comment, status) VALUES
    (1, 1, 2, 5, 'The solar power setup is a lifesaver during load-shedding! Fast WiFi for online lectures. Very clean environment.', 'published'),
    (2, 2, 4, 4, 'Very safe for female students. The electric fence and security guard give peace of mind. Highly recommended for CBU students.', 'published');
    ";
    $pdo->exec($seedReviews);

    $seedBookings = "
    INSERT INTO bookings (id, house_id, student_id, room_type, move_in_date, status, notes) VALUES
    (1, 1, 2, 'Single Room', '2026-09-01', 'accepted', 'Need a ground floor room if available.'),
    (2, 2, 4, 'Self-Contained Single', '2026-09-15', 'pending', 'Checking availability for semester 2 intake.');
    ";
    $pdo->exec($seedBookings);

    $seedVerifications = "
    INSERT INTO verification_requests (id, user_id, document_type, document_url, status, admin_notes) VALUES
    (1, 4, 'NRC / Student ID Card', 'uploads/docs/thabo_student_id.pdf', 'pending', 'Awaiting admin review of CBU student ID card');
    ";
    $pdo->exec($seedVerifications);

    $seedReports = "
    INSERT INTO reports (id, reporter_id, target_type, target_id, reason, details, status) VALUES
    (1, 2, 'house', 6, 'Unapproved Listing Inspection', 'Requesting safety verification on water supply prior to final approval.', 'pending');
    ";
    $pdo->exec($seedReports);
}

// Session helper initialization
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

<?php
/**
 * ShopLab Database Installation & Initialization
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

init_session();

$appName      = (string) app_config('app_name', 'ShopLab');
$currency     = (string) app_config('currency', 'MAD');
$allowReset   = (bool) app_config('allow_db_reset', false);
$results      = [];
$errorMessage = null;
$actionTaken  = null;

/**
 * Create schema tables if they do not exist.
 */
function create_schema(mysqli $conn): void
{
    $conn->query("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(100) NOT NULL UNIQUE,
            email VARCHAR(255) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            full_name VARCHAR(150) NOT NULL,
            role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS products (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            description TEXT NOT NULL,
            price DECIMAL(10,2) NOT NULL,
            stock INT NOT NULL DEFAULT 0,
            category VARCHAR(100) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS comments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            product_id INT NOT NULL,
            user_id INT NOT NULL,
            content TEXT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_comments_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
            CONSTRAINT fk_comments_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS credit_cards (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            card_holder VARCHAR(150) NOT NULL,
            card_number VARCHAR(19) NOT NULL,
            expiry_date VARCHAR(7) NOT NULL,
            cvv VARCHAR(4) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_credit_cards_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
}

/**
 * Seed initial fictional users, products, comments, and synthetic payment records.
 */
function seed_database(mysqli $conn): array
{
    $summary = [
        'users_inserted'        => 0,
        'products_inserted'     => 0,
        'comments_inserted'     => 0,
        'credit_cards_inserted' => 0,
    ];

    $conn->begin_transaction();

    try {
        // 1. Seed users and administrators
        $userCount = (int) $conn->query("SELECT COUNT(*) AS cnt FROM users")->fetch_assoc()['cnt'];
        if ($userCount === 0) {
            $seedUsers = [
                ['admin',   'admin@shoplab.local',   'Admin@2026!',   'System Administrator', 'admin'],
                ['manager', 'manager@shoplab.local', 'Manager@2026!', 'Store Manager',        'admin'],
                ['alice',   'alice@example.com',     'Alice@2026!',   'Alice Morgan',         'user'],
                ['bob',     'bob@example.com',       'Bob@2026!',     'Bob Wilson',           'user'],
                ['sarah',   'sarah@example.com',     'Sarah@2026!',   'Sarah Johnson',        'user'],
                ['david',   'david@example.com',     'David@2026!',   'David Martin',         'user'],
                ['john',    'john@example.com',      'John@2026!',    'John Smith',           'user'],
            ];

            $stmt = $conn->prepare(
                "INSERT INTO users (username, email, password, full_name, role) VALUES (?, ?, ?, ?, ?)"
            );
            foreach ($seedUsers as $u) {
                $hash = password_hash($u[2], PASSWORD_DEFAULT);
                $stmt->bind_param('sssss', $u[0], $u[1], $hash, $u[3], $u[4]);
                $stmt->execute();
                $summary['users_inserted']++;
            }
            $stmt->close();
        }

        // Map usernames to IDs for foreign keys
        $userIds = [];
        $res = $conn->query("SELECT id, username, full_name FROM users");
        while ($row = $res->fetch_assoc()) {
            $userIds[$row['username']] = [
                'id'        => (int) $row['id'],
                'full_name' => $row['full_name'],
            ];
        }

        // 2. Seed at least 25 products
        $productCount = (int) $conn->query("SELECT COUNT(*) AS cnt FROM products")->fetch_assoc()['cnt'];
        if ($productCount === 0) {
            $seedProducts = [
                ['Laptop Dell Latitude 5540', '15.6-inch Full HD business laptop with Intel Core i7 processor, 16GB RAM, and 512GB NVMe SSD.', 8500.00, 12, 'Laptops'],
                ['Samsung 27-inch QHD Monitor', '27-inch IPS QHD display with 75Hz refresh rate, ultra-thin bezels, and ergonomic height-adjustable stand.', 2400.00, 8, 'Monitors'],
                ['Logitech MX Wireless Mouse', 'Ergonomic wireless mouse with precision optical tracking, multi-device pairing, and USB-C fast charging.', 250.00, 45, 'Peripherals'],
                ['Mechanical Gaming Keyboard', 'Compact TKL mechanical keyboard with tactile brown switches, aluminum top plate, and white LED backlighting.', 680.00, 18, 'Peripherals'],
                ['iPhone 15 128GB', '6.1-inch Super Retina XDR display smartphone with A16 Bionic chip, dual-camera system, and USB-C.', 9200.00, 5, 'Smartphones'],
                ['Samsung Galaxy S24', '6.2-inch Dynamic AMOLED 2X smartphone with 256GB storage, triple camera array, and all-day battery.', 8100.00, 9, 'Smartphones'],
                ['Anker USB-C 7-in-1 Hub', 'Compact aluminum USB-C adapter featuring 4K HDMI output, 100W Power Delivery, SD card reader, and USB 3.0 ports.', 380.00, 32, 'Accessories'],
                ['SanDisk External SSD 1TB', 'Portable rugged NVMe external solid-state drive with up to 1050MB/s read speeds and IP65 water resistance.', 750.00, 0, 'Storage'],
                ['HyperX Cloud Gaming Headset', 'Over-ear stereo gaming headset with memory foam ear cushions, detachable noise-cancelling mic, and 53mm drivers.', 620.00, 14, 'Audio'],
                ['TP-Link AX3000 Wireless Router', 'Dual-band Wi-Fi 6 gigabit router with OFDMA technology, four high-gain antennas, and WPA3 encryption.', 890.00, 11, 'Networking'],
                ['Logitech C920 HD Pro Webcam', 'Full HD 1080p glass-lens webcam with autofocus, dual stereo microphones, and automatic low-light correction.', 540.00, 4, 'Peripherals'],
                ['JBL Flip Portable Bluetooth Speaker', 'Waterproof portable Bluetooth speaker delivering rich stereo sound and up to 12 hours of continuous playtime.', 950.00, 19, 'Audio'],
                ['Raspberry Pi 5 8GB Kit', 'Single-board computer with quad-core Arm Cortex-A76 CPU, 8GB LPDDR4X RAM, dual 4K HDMI, and power supply.', 1150.00, 7, 'Components'],
                ['Netgear 8-Port Gigabit Switch', 'Unmanaged 8-port Gigabit Ethernet desktop switch in a durable fanless metal housing for quiet office operation.', 320.00, 25, 'Networking'],
                ['Xiaomi 20000mAh Power Bank', 'High-capacity portable battery pack with 50W fast charging, dual USB-A ports, and bidirectional USB-C port.', 290.00, 30, 'Accessories'],
                ['Lenovo ThinkPad X1 Carbon', 'Ultralight 14-inch business ultrabook with carbon-fiber chassis, 16GB RAM, 1TB SSD, and backlit keyboard.', 12400.00, 3, 'Laptops'],
                ['LG UltraWide 34-inch Monitor', '34-inch curved WQHD IPS monitor designed for multitasking, color accuracy, and USB-C single-cable connectivity.', 4200.00, 6, 'Monitors'],
                ['HP LaserJet Pro Printer', 'Compact monochrome wireless laser printer with automatic duplex printing and mobile print support.', 2150.00, 0, 'Peripherals'],
                ['Seagate 4TB Desktop HDD', 'Reliable 3.5-inch SATA hard drive with 7200 RPM speed and 256MB cache for workstation backups and media.', 980.00, 16, 'Storage'],
                ['Corsair 32GB DDR5 RAM Kit', 'High-performance 32GB (2x16GB) 5600MHz DDR5 desktop memory kit with low-profile aluminum heatspreaders.', 1350.00, 10, 'Components'],
                ['Apple AirPods Pro (2nd Gen)', 'Active noise cancelling wireless earbuds with transparency mode, spatial audio, and MagSafe charging case.', 2600.00, 15, 'Audio'],
                ['Google Pixel 8 128GB', '6.2-inch Actua display smartphone with Tensor G3 processor, advanced computational photography, and 5G.', 6900.00, 4, 'Smartphones'],
                ['Samsung 990 PRO 2TB NVMe SSD', 'PCIe 4.0 M.2 internal solid-state drive built for heavy workloads, video editing, and fast OS boot times.', 1790.00, 13, 'Storage'],
                ['Belkin Surge Protector Strip', '8-outlet surge-protected power strip with 2-meter heavy-duty cord and dual USB-A charging ports.', 240.00, 40, 'Accessories'],
                ['Ubiquiti UniFi 6 Lite Access Point', 'Ceiling-mounted dual-band Wi-Fi 6 enterprise access point powered by 802.3af PoE for seamless coverage.', 1280.00, 8, 'Networking'],
                ['ASUS ROG Strix 24-inch Monitor', '24-inch Full HD 165Hz Fast IPS gaming monitor with 1ms response time and adaptive sync support.', 2100.00, 0, 'Monitors'],
                ['Keychron K2 Wireless Keyboard', '75% layout wireless mechanical keyboard compatible with Windows and macOS, featuring hot-swappable switches.', 840.00, 21, 'Peripherals'],
                ['Crucial 16GB DDR4 Laptop RAM', '3200MHz SODIMM memory upgrade module for compatible notebooks and compact mini PCs.', 420.00, 27, 'Components'],
            ];

            $stmt = $conn->prepare(
                "INSERT INTO products (name, description, price, stock, category) VALUES (?, ?, ?, ?, ?)"
            );
            foreach ($seedProducts as $p) {
                $stmt->bind_param('ssdis', $p[0], $p[1], $p[2], $p[3], $p[4]);
                $stmt->execute();
                $summary['products_inserted']++;
            }
            $stmt->close();
        }

        // Fetch product IDs
        $productIds = [];
        $res = $conn->query("SELECT id FROM products ORDER BY id ASC");
        while ($row = $res->fetch_assoc()) {
            $productIds[] = (int) $row['id'];
        }

        // 3. Seed at least 30 product comments
        $commentCount = (int) $conn->query("SELECT COUNT(*) AS cnt FROM comments")->fetch_assoc()['cnt'];
        if ($commentCount === 0 && !empty($productIds)) {
            $customerUsernames = ['alice', 'bob', 'sarah', 'david', 'john'];
            $seedComments = [
                [0,  'alice', 'Very reliable laptop for daily development work. Battery easily lasts through a full day of classes.'],
                [0,  'bob',   'Keyboard feels comfortable and the matte screen reduces glare nicely.'],
                [1,  'sarah', 'Sharp QHD resolution and accurate colors right out of the box.'],
                [1,  'david', 'Stand adjustment is smooth and takes up very little desk space.'],
                [2,  'john',  'Quiet clicks and smooth scrolling. Great value for the price.'],
                [2,  'alice', 'Switched between my laptop and desktop seamlessly with the bottom button.'],
                [3,  'bob',   'Tactile switches feel crisp without being overly loud in a shared office.'],
                [3,  'david', 'Solid aluminum frame, zero flex while typing.'],
                [4,  'sarah', 'Camera quality in low light is impressive and USB-C charging is convenient.'],
                [4,  'alice', 'Fast delivery and well packaged. Everything works as expected.'],
                [5,  'john',  'Bright AMOLED screen even outdoors. Very snappy performance.'],
                [6,  'bob',   'HDMI 4K output and passthrough charging work reliably on my ultrabook.'],
                [6,  'sarah', 'Compact enough to keep in my laptop sleeve every day.'],
                [7,  'david', 'Super fast file transfers when backing up virtual machine images.'],
                [7,  'alice', 'Hoping this comes back in stock soon, I want to order a second unit.'],
                [8,  'john',  'Very comfortable for long calls and study sessions. Microphone clarity is great.'],
                [9,  'bob',   'Wi-Fi 6 coverage improved signal strength across all rooms in our apartment.'],
                [9,  'david', 'Setup took less than five minutes and firmware updates are straightforward.'],
                [10, 'sarah', 'Video quality is sharp for remote presentations and team meetings.'],
                [11, 'alice', 'Rich sound for its size and battery life holds up well outdoors.'],
                [12, 'david', 'Runs Linux smoothly for home lab containers and lightweight services.'],
                [12, 'bob',   'Great starter kit with everything needed to boot up immediately.'],
                [13, 'john',  'Silent fanless switch, plug-and-play with full gigabit speeds.'],
                [14, 'sarah', 'Charges my phone and tablet quickly while traveling.'],
                [15, 'alice', 'Incredibly lightweight yet feels very sturdy. Best travel laptop I have used.'],
                [16, 'bob',   'Having two full-size code windows side by side on 34 inches boosts productivity.'],
                [18, 'david', 'Quiet operation and plenty of space for archived project backups.'],
                [19, 'john',  'Recognized at full 5600MHz speed on first boot with XMP enabled.'],
                [20, 'sarah', 'Noise cancellation blocks out cafe background noise effectively.'],
                [22, 'alice', 'Noticeably faster build times after upgrading to this NVMe drive.'],
                [24, 'bob',   'Stable PoE access point with zero drops under heavy client load.'],
                [26, 'john',  'Switching between macOS and Windows layouts with the side toggle is effortless.'],
            ];

            $stmt = $conn->prepare(
                "INSERT INTO comments (product_id, user_id, content) VALUES (?, ?, ?)"
            );
            foreach ($seedComments as $c) {
                $prodIndex = $c[0];
                $uname     = $c[1];
                $content   = $c[2];

                if (!isset($productIds[$prodIndex]) || !isset($userIds[$uname])) {
                    continue;
                }
                $pid = $productIds[$prodIndex];
                $uid = $userIds[$uname]['id'];
                $stmt->bind_param('iis', $pid, $uid, $content);
                $stmt->execute();
                $summary['comments_inserted']++;
            }
            $stmt->close();
        }

        // 4. Seed at least 10 synthetic credit card records
        $cardCount = (int) $conn->query("SELECT COUNT(*) AS cnt FROM credit_cards")->fetch_assoc()['cnt'];
        if ($cardCount === 0) {
            $seedCards = [
                ['alice', 'Alice Morgan',  '4532-0100-0000-0011', '08/2028', '412'],
                ['alice', 'Alice Morgan',  '5412-0200-0000-0012', '11/2027', '839'],
                ['bob',   'Bob Wilson',    '4532-0100-0000-0021', '03/2029', '274'],
                ['bob',   'Bob Wilson',    '5412-0200-0000-0022', '07/2028', '591'],
                ['sarah', 'Sarah Johnson', '4532-0100-0000-0031', '01/2028', '648'],
                ['sarah', 'Sarah Johnson', '5412-0200-0000-0032', '09/2029', '105'],
                ['david', 'David Martin',  '4532-0100-0000-0041', '05/2027', '733'],
                ['david', 'David Martin',  '5412-0200-0000-0042', '12/2028', '926'],
                ['john',  'John Smith',    '4532-0100-0000-0051', '04/2029', '384'],
                ['john',  'John Smith',    '5412-0200-0000-0052', '10/2027', '517'],
                ['alice', 'Alice Morgan',  '4916-0300-0000-0061', '06/2029', '209'],
                ['bob',   'Bob Wilson',    '4916-0300-0000-0071', '02/2028', '864'],
            ];

            $stmt = $conn->prepare(
                "INSERT INTO credit_cards (user_id, card_holder, card_number, expiry_date, cvv) VALUES (?, ?, ?, ?, ?)"
            );
            foreach ($seedCards as $card) {
                $uname = $card[0];
                if (!isset($userIds[$uname])) {
                    continue;
                }
                $uid = $userIds[$uname]['id'];
                $stmt->bind_param('issss', $uid, $card[1], $card[2], $card[3], $card[4]);
                $stmt->execute();
                $summary['credit_cards_inserted']++;
            }
            $stmt->close();
        }

        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }

    return $summary;
}

/**
 * Fetch current row counts for all tables.
 */
function get_table_counts(mysqli $conn): array
{
    $tables = ['users', 'products', 'comments', 'credit_cards'];
    $counts = [];
    foreach ($tables as $t) {
        $res = $conn->query("SELECT COUNT(*) AS cnt FROM `$t`");
        $counts[$t] = (int) $res->fetch_assoc()['cnt'];
    }
    return $counts;
}

// Execute installation automatically on first visit or when POST action is submitted
try {
    $serverConn = get_server_connection();
    $serverConn->query(
        "CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
    );
    $serverConn->close();

    $conn = get_db_connection();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $postAction = $_POST['action'] ?? '';
        if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
            $errorMessage = 'Invalid request token. Please reload the page and try again.';
        } elseif ($postAction === 'reset') {
            if (!$allowReset) {
                $errorMessage = 'Database reset is disabled in config/app.php.';
            } else {
                $conn->query("SET FOREIGN_KEY_CHECKS = 0");
                $conn->query("DROP TABLE IF EXISTS credit_cards");
                $conn->query("DROP TABLE IF EXISTS comments");
                $conn->query("DROP TABLE IF EXISTS products");
                $conn->query("DROP TABLE IF EXISTS users");
                $conn->query("SET FOREIGN_KEY_CHECKS = 1");

                create_schema($conn);
                $results = seed_database($conn);
                reset_demo_tokens();
                $actionTaken = 'reset';
            }
        } elseif ($postAction === 'install') {
            create_schema($conn);
            $results = seed_database($conn);
            $actionTaken = 'install';
        }
    } else {
        // Automatic idempotent initialization on GET
        create_schema($conn);
        $results = seed_database($conn);
        $actionTaken = 'auto';
    }

    $counts = get_table_counts($conn);
    $conn->close();
} catch (Throwable $e) {
    $errorMessage = 'Database setup error: ' . $e->getMessage();
    $counts = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup — <?= e($appName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(base_url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="bg-light d-flex flex-column min-vh-100">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-header bg-primary-dark text-white py-4 px-4">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-3">
                            <div class="bg-white bg-opacity-10 rounded-3 p-2">
                                <i class="bi bi-bag-check-fill fs-3 text-white"></i>
                            </div>
                            <div>
                                <h1 class="h4 mb-0 fw-bold"><?= e($appName) ?> Installer</h1>
                                <p class="mb-0 small text-white-50">Database schema &amp; initial catalog setup</p>
                            </div>
                        </div>
                        <span class="badge bg-light text-dark"><?= e($currency) ?></span>
                    </div>
                </div>

                <div class="card-body p-4">
                    <?php if ($errorMessage !== null): ?>
                        <div class="alert alert-danger d-flex align-items-center gap-2" role="alert">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            <div><?= e($errorMessage) ?></div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-success d-flex align-items-center gap-2" role="alert">
                            <i class="bi bi-check-circle-fill"></i>
                            <div>
                                <?php if ($actionTaken === 'reset'): ?>
                                    Database has been reset and re-seeded successfully.
                                <?php elseif ($results['users_inserted'] > 0 || $results['products_inserted'] > 0): ?>
                                    Database initialized and sample data installed successfully.
                                <?php else: ?>
                                    Database schema and sample data are already installed and ready.
                                <?php endif; ?>
                            </div>
                        </div>

                        <h2 class="h6 text-uppercase text-muted fw-semibold mt-4 mb-3">Database Status (<?= e(DB_NAME) ?>)</h2>
                        <div class="row g-3 mb-4">
                            <div class="col-6 col-md-3">
                                <div class="border rounded-3 p-3 bg-white text-center">
                                    <div class="text-muted small">Users</div>
                                    <div class="fs-4 fw-bold text-primary-dark"><?= (int) ($counts['users'] ?? 0) ?></div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="border rounded-3 p-3 bg-white text-center">
                                    <div class="text-muted small">Products</div>
                                    <div class="fs-4 fw-bold text-primary-dark"><?= (int) ($counts['products'] ?? 0) ?></div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="border rounded-3 p-3 bg-white text-center">
                                    <div class="text-muted small">Comments</div>
                                    <div class="fs-4 fw-bold text-primary-dark"><?= (int) ($counts['comments'] ?? 0) ?></div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="border rounded-3 p-3 bg-white text-center">
                                    <div class="text-muted small">Payment Profiles</div>
                                    <div class="fs-4 fw-bold text-primary-dark"><?= (int) ($counts['credit_cards'] ?? 0) ?></div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center pt-2 border-top">
                            <div class="d-flex gap-2">
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="install">
                                    <button type="submit" class="btn btn-outline-secondary">
                                        <i class="bi bi-arrow-repeat me-1"></i>Verify Installation
                                    </button>
                                </form>

                                <?php if ($allowReset): ?>
                                    <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#resetDbModal">
                                        <i class="bi bi-trash3 me-1"></i>Reset Database
                                    </button>
                                <?php endif; ?>
                            </div>

                            <a href="<?= e(base_url('index.php')) ?>" class="btn btn-primary px-4">
                                Open <?= e($appName) ?> <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($allowReset): ?>
<div class="modal fade" id="resetDbModal" tabindex="-1" aria-labelledby="resetDbModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="resetDbModalLabel">Confirm Database Reset</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                This will drop all existing tables in <strong><?= e(DB_NAME) ?></strong>, recreate the schema, and restore the default seed data. Any custom products, users, or comments will be lost.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="post" class="d-inline">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="reset">
                    <button type="submit" class="btn btn-danger">Yes, Reset Database</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
session_start();
define('API_URL', 'http://localhost:5000');

// Check if user is logged in
if (!isset($_SESSION['user']) || !isset($_SESSION['cookie_file'])) {
    header("Location: ../login.php");
    exit();
}

$cookieFile = $_SESSION['cookie_file'];

// Verify session with backend
$ch = curl_init(API_URL . '/api/auth/me');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_COOKIEFILE => $cookieFile,
]);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200) {
    if (file_exists($cookieFile)) {
        unlink($cookieFile);
    }
    unset($_SESSION['user'], $_SESSION['cookie_file']);
    header("Location: ../login.php");
    exit();
}

// Get publishers
$ch = curl_init(API_URL . '/api/publishers');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_COOKIEFILE => $cookieFile,
]);
$publishersResponse = curl_exec($ch);
$publishersCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$publishers = [];
if ($publishersCode === 200 && !empty($publishersResponse)) {
    $publishersData = json_decode($publishersResponse, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        $publishers = $publishersData;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Publishers - MSEUF Library</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #8f0000;
            --primary-light: #b30000;
            --primary-dark: #6b0000;
            --primary-gradient: linear-gradient(135deg, #8f0000 0%, #6b0000 100%);
            --secondary: #2c3e50;
            --bg-main: #f0f2f5;
            --bg-white: #ffffff;
            --text-dark: #1a202c;
            --text-muted: #718096;
            --border: #e2e8f0;
            --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 12px rgba(0, 0, 0, 0.08);
            --shadow-lg: 0 10px 40px rgba(0, 0, 0, 0.12);
            --shadow-xl: 0 20px 60px rgba(0, 0, 0, 0.15);
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--bg-main);
            color: var(--text-dark);
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }

        /* Header */
        .header {
            background: var(--bg-white);
            color: var(--text-dark);
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--shadow-sm);
            position: sticky;
            top: 0;
            z-index: 100;
            border-bottom: 1px solid var(--border);
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 1.35rem;
            font-weight: 700;
            color: var(--primary);
        }

        .logo img {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            box-shadow: var(--shadow-sm);
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.5rem 1rem;
            background: var(--bg-main);
            border-radius: 12px;
            transition: all 0.3s ease;
        }

        .user-info:hover {
            background: #e8eaed;
        }

        .user-avatar {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: var(--primary-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.95rem;
            box-shadow: var(--shadow-sm);
        }

        .user-name {
            font-weight: 600;
            font-size: 0.9rem;
            color: var(--text-dark);
        }

        .logout-btn {
            background: var(--primary-gradient);
            color: white;
            border: none;
            padding: 0.65rem 1.5rem;
            border-radius: 10px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            font-size: 0.9rem;
            box-shadow: var(--shadow-sm);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .logout-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        /* Layout */
        .container {
            display: flex;
            min-height: calc(100vh - 74px);
        }

        /* Sidebar */
        .sidebar {
            width: 260px;
            background: var(--bg-white);
            padding: 1.5rem 0;
            box-shadow: var(--shadow-sm);
            border-right: 1px solid var(--border);
        }

        .sidebar-section {
            margin-bottom: 2rem;
            padding: 0 1rem;
        }

        .sidebar-title {
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            color: var(--text-muted);
            margin-bottom: 0.75rem;
            letter-spacing: 1px;
            padding: 0 0.75rem;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 0.875rem;
            padding: 0.875rem 0.75rem;
            color: var(--text-dark);
            text-decoration: none;
            transition: all 0.25s ease;
            border-radius: 10px;
            margin-bottom: 0.25rem;
            font-weight: 500;
            font-size: 0.9rem;
        }

        .sidebar a:hover {
            background: var(--bg-main);
            color: var(--primary);
            transform: translateX(4px);
        }

        .sidebar a.active {
            background: var(--primary-gradient);
            color: white;
            font-weight: 600;
            box-shadow: var(--shadow-md);
        }

        .sidebar a.active .sidebar-icon {
            transform: scale(1.1);
        }

        .sidebar-icon {
            font-size: 1.25rem;
            width: 24px;
            text-align: center;
            transition: transform 0.3s ease;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            padding: 2rem;
            overflow-y: auto;
            background: var(--bg-main);
        }

        .page-header {
            margin-bottom: 2rem;
            background: var(--bg-white);
            padding: 2rem;
            border-radius: 16px;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border);
        }

        .page-title {
            font-size: 2rem;
            font-weight: 800;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
        }

        .page-subtitle {
            color: var(--text-muted);
            font-size: 1rem;
            font-weight: 400;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: var(--bg-white);
            padding: 1.75rem;
            border-radius: 16px;
            box-shadow: var(--shadow-sm);
            display: flex;
            align-items: center;
            gap: 1rem;
            border: 1px solid var(--border);
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-md);
        }

        .stat-icon {
            width: 70px;
            height: 70px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            flex-shrink: 0;
        }

        .stat-icon-warning {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
        }

        .stat-icon-success {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
        }

        .stat-icon-danger {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
        }

        .stat-content {
            flex: 1;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 800;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.25rem;
            line-height: 1;
        }

        .stat-label {
            color: var(--text-muted);
            font-size: 0.85rem;
            font-weight: 600;
        }

        /* Toolbar */
        .toolbar {
            background: var(--bg-white);
            padding: 1.75rem;
            border-radius: 16px;
            margin-bottom: 1.5rem;
            display: flex;
            gap: 1.25rem;
            align-items: flex-end;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border);
            flex-wrap: wrap;
        }

        .search-box {
            flex: 1;
            min-width: 250px;
            position: relative;
        }

        .search-box label {
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: block;
            margin-bottom: 0.5rem;
        }

        .search-box input {
            width: 100%;
            padding: 0.75rem 1rem 0.75rem 2.75rem;
            border: 1px solid var(--border);
            border-radius: 10px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .search-box input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(143, 0, 0, 0.1);
        }

        .search-icon {
            position: absolute;
            left: 1rem;
            bottom: 0.875rem;
            color: var(--text-muted);
            font-size: 1rem;
        }

        /* Card */
        .card {
            background: var(--bg-white);
            border-radius: 16px;
            box-shadow: var(--shadow-sm);
            overflow: hidden;
            border: 1px solid var(--border);
        }

        /* Table */
        .table-responsive {
            overflow-x: auto;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table thead {
            background: linear-gradient(to bottom, #f8f9fa 0%, #ffffff 100%);
        }

        .data-table th {
            padding: 1.125rem 1.75rem;
            text-align: left;
            font-weight: 700;
            color: var(--text-muted);
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            border-bottom: 2px solid var(--border);
        }

        .data-table td {
            padding: 1.25rem 1.75rem;
            border-bottom: 1px solid var(--border);
            color: var(--text-dark);
            font-size: 0.9rem;
        }

        .data-table tbody tr {
            transition: all 0.2s ease;
        }

        .data-table tbody tr:hover {
            background: #fafbfc;
            transform: scale(1.005);
        }

        .data-table tbody tr:last-child td {
            border-bottom: none;
        }

        /* Contact Info */
        .contact-info {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .contact-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.85rem;
            color: var(--text-muted);
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .action-btn {
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-size: 0.85rem;
            cursor: pointer;
            border: none;
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            font-weight: 600;
            color: white;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .btn-success {
            background: var(--success);
        }

        .btn-success:hover {
            background: #059669;
        }

        .btn-warning {
            background: var(--warning);
        }

        .btn-warning:hover {
            background: #d97706;
        }

        .btn-danger {
            background: var(--danger);
        }

        .btn-danger:hover {
            background: #dc2626;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 5rem 2rem;
            color: var(--text-muted);
        }

        .empty-state-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.3;
            filter: grayscale(1);
        }

        .empty-state-text {
            font-size: 1rem;
            font-weight: 500;
        }

        /* Scrollbar */
        ::-webkit-scrollbar {
            width: 10px;
            height: 10px;
        }

        ::-webkit-scrollbar-track {
            background: var(--bg-main);
            border-radius: 5px;
        }

        ::-webkit-scrollbar-thumb {
            background: #cbd5e0;
            border-radius: 5px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #a0aec0;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 16px;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: var(--shadow-xl);
        }

        .modal-header {
            padding: 1.5rem 2rem;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text-dark);
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--text-muted);
            padding: 0;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: all 0.2s ease;
        }

        .modal-close:hover {
            background: var(--bg-main);
            color: var(--text-dark);
        }

        .modal-body {
            padding: 2rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--text-dark);
            font-size: 0.9rem;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--border);
            border-radius: 10px;
            font-size: 0.95rem;
            font-family: inherit;
            transition: all 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(143, 0, 0, 0.1);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .modal-footer {
            padding: 1.5rem 2rem;
            border-top: 1px solid var(--border);
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .page-header, .toolbar, .card, .stat-card {
            animation: fadeInUp 0.5s ease forwards;
        }

        .toolbar { animation-delay: 0.1s; }
        .stats-grid { animation-delay: 0.05s; }
        .card { animation-delay: 0.2s; }

        /* Responsive */
        @media (max-width: 1024px) {
            .sidebar {
                width: 220px;
            }

            .main-content {
                padding: 1.5rem;
            }
        }

        @media (max-width: 768px) {
            .header {
                padding: 1rem;
            }

            .logo {
                font-size: 1.15rem;
            }

            .user-name {
                display: none;
            }

            .sidebar {
                display: none;
            }

            .main-content {
                padding: 1rem;
            }

            .page-header {
                padding: 1.5rem;
            }

            .toolbar {
                flex-direction: column;
                padding: 1.25rem;
            }

            .search-box {
                width: 100%;
                min-width: 100%;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .data-table th,
            .data-table td {
                padding: 1rem;
                font-size: 0.85rem;
            }

            .action-buttons {
                flex-direction: column;
            }

            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <div class="header-left">
            <div class="logo">
                <img src="../assets/images/school_logo.png" alt="MSEUF Logo">
                <span>MSEUF Library</span>
            </div>
        </div>
        <div class="header-right">
            <div class="user-info">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($_SESSION['user']['first_name'], 0, 1)); ?>
                </div>
                <div class="user-name"><?php echo htmlspecialchars($_SESSION['user']['first_name'] . ' ' . $_SESSION['user']['last_name']); ?></div>
            </div>
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </div>

    <div class="container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-section">
                <div class="sidebar-title">Main Menu</div>
                <a href="dashboard.php">
                    <span class="sidebar-icon">📊</span>
                    <span>Dashboard</span>
                </a>
                <a href="books.php">
                    <span class="sidebar-icon">📚</span>
                    <span>Books</span>
                </a>
                <a href="users.php">
                    <span class="sidebar-icon">👥</span>
                    <span>Borrowers</span>
                </a>
                <a href="transactions.php">
                    <span class="sidebar-icon">📖</span>
                    <span>Transactions</span>
                </a>
            </div>

            <div class="sidebar-section">
                <div class="sidebar-title">Management</div>
                <a href="reservations.php">
                    <span class="sidebar-icon">📋</span>
                    <span>Reservations</span>
                </a>
            </div>

            <div class="sidebar-section">
                <div class="sidebar-title">Library Data</div>
                <a href="authors.php">
                    <span class="sidebar-icon">✍️</span>
                    <span>Authors</span>
                </a>
                <a href="categories.php">
                    <span class="sidebar-icon">🗂️</span>
                    <span>Categories</span>
                </a>
                <a href="publishers.php" class="active">
                    <span class="sidebar-icon">🏢</span>
                    <span>Publishers</span>
                </a>
            </div>
        </div>

        <!-- Main Content -->
        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Publishers Management</h1>
                <p class="page-subtitle">Manage book publishers and their contact information in the library system</p>
            </div>

            <!-- Statistics -->
            <div class="stats-grid">
                <?php
                $totalPublishers = count($publishers);
                $publishersWithContact = count(array_filter($publishers, fn($p) => !empty($p['phone']) || !empty($p['email'])));
                $publishersWithoutContact = $totalPublishers - $publishersWithContact;
                ?>
                <div class="stat-card">
                    <div class="stat-icon stat-icon-warning">
                        <i class="fas fa-building"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo $totalPublishers; ?></div>
                        <div class="stat-label">Total Publishers</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon stat-icon-success">
                        <i class="fas fa-address-book"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo $publishersWithContact; ?></div>
                        <div class="stat-label">With Contact Info</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon stat-icon-danger">
                        <i class="fas fa-exclamation-circle"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo $publishersWithoutContact; ?></div>
                        <div class="stat-label">Without Contact Info</div>
                    </div>
                </div>
            </div>

            <!-- Toolbar -->
            <div class="toolbar">
                <div class="search-box">
                    <label><i class="fas fa-search"></i> Search</label>
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" id="searchInput" placeholder="Search by publisher name or country..." onkeyup="filterPublishers()">
                </div>
                <button class="action-btn btn-success" onclick="openAddModal()">
                    <i class="fas fa-plus"></i> Add Publisher
                </button>
            </div>

            <!-- Publishers Table -->
            <div class="card">
                <div class="table-responsive">
                    <table class="data-table" id="publishersTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Publisher Name</th>
                                <th>Country</th>
                                <th>Contact</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($publishers) > 0): ?>
                                <?php foreach ($publishers as $publisher): ?>
                                <tr>
                                    <td><strong>#<?php echo $publisher['publisher_id']; ?></strong></td>
                                    <td><?php echo htmlspecialchars($publisher['publisher_name']); ?></td>
                                    <td><?php echo htmlspecialchars($publisher['country'] ?? 'N/A'); ?></td>
                                    <td>
                                        <div class="contact-info">
                                            <?php if ($publisher['phone']): ?>
                                                <div class="contact-item">
                                                    <i class="fas fa-phone"></i>
                                                    <?php echo htmlspecialchars($publisher['phone']); ?>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ($publisher['email']): ?>
                                                <div class="contact-item">
                                                    <i class="fas fa-envelope"></i>
                                                    <?php echo htmlspecialchars($publisher['email']); ?>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ($publisher['website']): ?>
                                                <div class="contact-item">
                                                    <i class="fas fa-globe"></i>
                                                    <?php echo htmlspecialchars($publisher['website']); ?>
                                                </div>
                                            <?php endif; ?>
                                            <?php if (!$publisher['phone'] && !$publisher['email'] && !$publisher['website']): ?>
                                                <span style="color: var(--text-muted);">No contact info</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="action-btn btn-warning" onclick='editPublisher(<?php echo json_encode($publisher); ?>)'>
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                            <button class="action-btn btn-danger" onclick="deletePublisher(<?php echo $publisher['publisher_id']; ?>)">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5">
                                        <div class="empty-state">
                                            <div class="empty-state-icon">🏢</div>
                                            <div class="empty-state-text">No publishers found</div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Add/Edit Publisher Modal -->
    <div class="modal" id="publisherModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="modalTitle">Add Publisher</h2>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <form id="publisherForm" onsubmit="savePublisher(event)">
                <div class="modal-body">
                    <input type="hidden" id="publisherId" name="publisher_id">
                    
                    <div class="form-group">
                        <label>Publisher Name *</label>
                        <input type="text" id="publisherName" name="publisher_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Country</label>
                        <input type="text" id="country" name="country" placeholder="e.g., Philippines, United States">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="text" id="phoneNumber" name="phone" placeholder="+63 123 456 7890">
                        </div>
                        
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" id="email" name="email" placeholder="publisher@example.com">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Website</label>
                        <input type="url" id="website" name="website" placeholder="https://www.example.com">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="action-btn" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="action-btn btn-success">Save Publisher</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let isEditMode = false;

        function openAddModal() {
            isEditMode = false;
            document.getElementById('modalTitle').textContent = 'Add Publisher';
            document.getElementById('publisherForm').reset();
            document.getElementById('publisherId').value = '';
            document.getElementById('publisherModal').classList.add('active');
        }

        function editPublisher(publisher) {
            isEditMode = true;
            document.getElementById('modalTitle').textContent = 'Edit Publisher';
            document.getElementById('publisherId').value = publisher.publisher_id;
            document.getElementById('publisherName').value = publisher.publisher_name || '';
            document.getElementById('country').value = publisher.country || '';
            document.getElementById('phoneNumber').value = publisher.phone || '';
            document.getElementById('email').value = publisher.email || '';
            document.getElementById('website').value = publisher.website || '';
            document.getElementById('publisherModal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('publisherModal').classList.remove('active');
        }

        async function savePublisher(event) {
            event.preventDefault();
            
            const formData = new FormData(event.target);
            const data = Object.fromEntries(formData.entries());
            
            const publisherId = document.getElementById('publisherId').value;
            const url = publisherId 
                ? `<?php echo API_URL; ?>/api/publishers/${publisherId}`
                : '<?php echo API_URL; ?>/api/publishers';
            const method = publisherId ? 'PUT' : 'POST';

            try {
                const response = await fetch(url, {
                    method: method,
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Dev-Admin': '1'
                    },
                    body: JSON.stringify(data),
                    credentials: 'include'
                });

                const result = await response.json();

                if (response.ok) {
                    alert(result.message || 'Publisher saved successfully!');
                    closeModal();
                    location.reload();
                } else {
                    alert('Error: ' + (result.error || 'Failed to save publisher'));
                }
            } catch (error) {
                alert('Error: ' + error.message);
            }
        }

        async function deletePublisher(publisherId) {
            if (!confirm('Are you sure you want to delete this publisher?')) {
                return;
            }

            try {
                const response = await fetch(`<?php echo API_URL; ?>/api/publishers/${publisherId}`, {
                    method: 'DELETE',
                    headers: {
                        'X-Dev-Admin': '1'
                    },
                    credentials: 'include'
                });

                const result = await response.json();

                if (response.ok) {
                    alert(result.message || 'Publisher deleted successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + (result.error || 'Failed to delete publisher'));
                }
            } catch (error) {
                alert('Error: ' + error.message);
            }
        }

        function filterPublishers() {
            const searchText = document.getElementById('searchInput').value.toLowerCase();
            const table = document.getElementById('publishersTable');
            const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');

            for (let row of rows) {
                const cells = row.getElementsByTagName('td');
                if (cells.length === 0) continue;

                const name = cells[1].textContent.toLowerCase();
                const country = cells[2].textContent.toLowerCase();

                const matchesSearch = name.includes(searchText) || country.includes(searchText);

                row.style.display = matchesSearch ? '' : 'none';
            }
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('publisherModal');
            if (event.target === modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>
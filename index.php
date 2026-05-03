<?php
// Ensure proper permissions for Render deployment
umask(0);

// JSON File Configuration
define('DATA_FILE', __DIR__ . '/data.json');

// Initialize data file if it doesn't exist
if (!file_exists(DATA_FILE)) {
    $initial_data = [
        'users' => [
            [
                'id' => 1,
                'first_name' => 'John',
                'last_name' => 'Doe',
                'email' => 'john@example.com',
                'phone' => '555-1234',
                'city' => 'New York',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ],
            [
                'id' => 2,
                'first_name' => 'Jane',
                'last_name' => 'Smith',
                'email' => 'jane@example.com',
                'phone' => '555-5678',
                'city' => 'Los Angeles',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ],
            [
                'id' => 3,
                'first_name' => 'Bob',
                'last_name' => 'Johnson',
                'email' => 'bob@example.com',
                'phone' => '555-9999',
                'city' => 'Chicago',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ]
        ],
        'next_id' => 4
    ];
    file_put_contents(DATA_FILE, json_encode($initial_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

// Read JSON data
function read_data() {
    if (!file_exists(DATA_FILE)) {
        return ['users' => [], 'next_id' => 1];
    }
    return json_decode(file_get_contents(DATA_FILE), true);
}

// Write JSON data
function write_data($data) {
    return file_put_contents(DATA_FILE, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

// Get next available ID
function get_next_id($data) {
    if (empty($data['users'])) {
        return 1;
    }
    $max_id = 0;
    foreach ($data['users'] as $user) {
        if ($user['id'] > $max_id) {
            $max_id = $user['id'];
        }
    }
    return $max_id + 1;
}

$action = isset($_GET['action']) ? $_GET['action'] : 'read';
$message = '';
$error = '';
$data = read_data();

// CREATE Operation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $city = trim($_POST['city'] ?? '');
    
    if (empty($first_name) || empty($last_name) || empty($email)) {
        $error = "First name, last name, and email are required!";
    } else {
        // Check if email already exists
        $email_exists = false;
        foreach ($data['users'] as $user) {
            if ($user['email'] === $email) {
                $email_exists = true;
                break;
            }
        }
        
        if ($email_exists) {
            $error = "Email already exists!";
        } else {
            $new_user = [
                'id' => get_next_id($data),
                'first_name' => $first_name,
                'last_name' => $last_name,
                'email' => $email,
                'phone' => $phone,
                'city' => $city,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            $data['users'][] = $new_user;
            if (write_data($data)) {
                $message = "Record created successfully!";
                header("Location: index.php");
                exit();
            } else {
                $error = "Error saving record!";
            }
        }
    }
}

// UPDATE Operation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    $id = (int)$_POST['id'];
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $city = trim($_POST['city'] ?? '');
    
    if (empty($first_name) || empty($last_name) || empty($email)) {
        $error = "First name, last name, and email are required!";
    } else {
        // Check if email exists for another user
        $email_exists = false;
        foreach ($data['users'] as $user) {
            if ($user['email'] === $email && $user['id'] != $id) {
                $email_exists = true;
                break;
            }
        }
        
        if ($email_exists) {
            $error = "Email already exists!";
        } else {
            // Find and update user
            foreach ($data['users'] as &$user) {
                if ($user['id'] === $id) {
                    $user['first_name'] = $first_name;
                    $user['last_name'] = $last_name;
                    $user['email'] = $email;
                    $user['phone'] = $phone;
                    $user['city'] = $city;
                    $user['updated_at'] = date('Y-m-d H:i:s');
                    break;
                }
            }
            
            if (write_data($data)) {
                $message = "Record updated successfully!";
                header("Location: index.php");
                exit();
            } else {
                $error = "Error updating record!";
            }
        }
    }
}

// DELETE Operation
if (isset($_GET['delete_id'])) {
    $id = (int)$_GET['delete_id'];
    
    $data['users'] = array_filter($data['users'], function($user) use ($id) {
        return $user['id'] !== $id;
    });
    
    if (write_data($data)) {
        $message = "Record deleted successfully!";
        header("Location: index.php");
        exit();
    } else {
        $error = "Error deleting record!";
    }
}

// READ All Records
$users = $data['users'];

// Sort by created_at descending
usort($users, function($a, $b) {
    return strtotime($b['created_at']) - strtotime($a['created_at']);
});

// GET Single Record for Editing
$edit_user = null;
if (isset($_GET['edit_id'])) {
    $id = (int)$_GET['edit_id'];
    foreach ($data['users'] as $user) {
        if ($user['id'] === $id) {
            $edit_user = $user;
            break;
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CRUD System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>📋 User Management CRUD System</h1>
        </header>

        <!-- Messages -->
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="content">
            <!-- Form Section -->
            <div class="form-section">
                <h2><?php echo $edit_user ? 'Edit User' : 'Add New User'; ?></h2>
                <form method="POST" class="form">
                    <input type="hidden" name="action" value="<?php echo $edit_user ? 'update' : 'create'; ?>">
                    <?php if ($edit_user): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_user['id']; ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="first_name">First Name *</label>
                        <input type="text" id="first_name" name="first_name" required 
                               value="<?php echo $edit_user ? htmlspecialchars($edit_user['first_name']) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="last_name">Last Name *</label>
                        <input type="text" id="last_name" name="last_name" required
                               value="<?php echo $edit_user ? htmlspecialchars($edit_user['last_name']) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" required
                               value="<?php echo $edit_user ? htmlspecialchars($edit_user['email']) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="phone">Phone</label>
                        <input type="tel" id="phone" name="phone"
                               value="<?php echo $edit_user ? htmlspecialchars($edit_user['phone']) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="city">City</label>
                        <input type="text" id="city" name="city"
                               value="<?php echo $edit_user ? htmlspecialchars($edit_user['city']) : ''; ?>">
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <?php echo $edit_user ? 'Update User' : 'Create User'; ?>
                        </button>
                        <?php if ($edit_user): ?>
                            <a href="index.php" class="btn btn-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Table Section -->
            <div class="table-section">
                <h2>Users List (<?php echo count($users); ?> total)</h2>
                <?php if (count($users) > 0): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>First Name</th>
                                <th>Last Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>City</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?php echo $user['id']; ?></td>
                                    <td><?php echo htmlspecialchars($user['first_name']); ?></td>
                                    <td><?php echo htmlspecialchars($user['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><?php echo htmlspecialchars($user['phone']); ?></td>
                                    <td><?php echo htmlspecialchars($user['city']); ?></td>
                                    <td><?php echo date('Y-m-d', strtotime($user['created_at'])); ?></td>
                                    <td class="actions">
                                        <a href="index.php?edit_id=<?php echo $user['id']; ?>" class="btn btn-edit">Edit</a>
                                        <a href="index.php?delete_id=<?php echo $user['id']; ?>" class="btn btn-delete" onclick="return confirm('Are you sure?')">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p class="no-records">No users found. Create one to get started!</p>
                <?php endif; ?>
            </div>
        </div>

        <footer>
            <p>&copy; 2026 CRUD System | JSON-based | Ready for Render Deployment</p>
        </footer>
    </div>
</body>
</html>

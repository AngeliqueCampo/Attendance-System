<?php
require_once __DIR__ . '/../auth/session.php';
require_once __DIR__ . '/../class/admin_class.php';

// admin access
Session::requireAdmin();

$admin = new Admin();
$currentUser = Session::getCurrentUser();
$message = '';

// handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_POST['user_id'];
    $action = $_POST['action'];
    $notes = $_POST['notes'] ?? '';

    if ($action == 'approve') {
        if ($admin->updateRegistrationStatus($user_id, 'approved', $notes)) {
            $message = '<div class="bg-green-100 text-green-800 border border-green-300 px-4 py-3 rounded-lg mb-6">✅ Registration approved successfully!</div>';
        } else {
            $message = '<div class="bg-red-100 text-red-800 border border-red-300 px-4 py-3 rounded-lg mb-6">❌ Error approving registration.</div>';
        }
    } elseif ($action == 'reject') {
        if ($admin->updateRegistrationStatus($user_id, 'rejected', $notes)) {
            $message = '<div class="bg-yellow-100 text-yellow-800 border border-yellow-300 px-4 py-3 rounded-lg mb-6">⚠️ Registration rejected successfully.</div>';
        } else {
            $message = '<div class="bg-red-100 text-red-800 border border-red-300 px-4 py-3 rounded-lg mb-6">❌ Error rejecting registration.</div>';
        }
    }
}

// get pending registrations
$pendingStudents = $admin->getPendingRegistrations();

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Approve Registrations - Admin</title>

  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;600&display=swap" rel="stylesheet">

  <style>
    :root {
      --primary: #217B71;
      --accent: #8ACBA9;
      --light: #F0FFE3;
    }
    body {
      font-family: 'Instrument Sans', sans-serif;
    }
    .bg-primary { background-color: var(--primary); }
    .bg-accent { background-color: var(--accent); }
    .bg-light { background-color: var(--light); }
    .text-primary { color: var(--primary); }
  </style>
</head>
<body class="bg-light min-h-screen flex flex-col">

  <!-- header -->
  <header class="bg-primary text-white py-6 shadow-md">
    <div class="container mx-auto px-6 flex justify-between items-center">
      <h1 class="text-3xl font-bold">Admin Dashboard</h1>
      <div class="flex items-center gap-4">
        <span class="text-sm">Welcome, <?php echo htmlspecialchars($currentUser['username']); ?></span>
        <a href="../auth/logout.php" class="bg-white text-primary px-4 py-2 rounded-lg hover:bg-gray-100 font-medium text-sm">
          🚪 Logout
        </a>
      </div>
    </div>
  </header>

  <!-- navigation -->
  <nav class="bg-white border-b border-gray-200 shadow-sm">
    <div class="container mx-auto px-6 py-3 flex justify-center gap-6">
      <a href="admin__dashboard.php" class="text-gray-700 hover:text-primary font-medium">🏠 Dashboard</a>
      <a href="../students.php" class="text-gray-700 hover:text-primary font-medium">👥 Students</a>
      <a href="approve_students.php" class="text-primary font-semibold">✅ Account Registration</a>
      <a href="approve_excuses.php" class="text-gray-700 hover:text-primary font-medium">📝 Excuse Requests</a>
      <a href="../attendance.php" class="text-gray-700 hover:text-primary font-medium">📊 Attendance</a>
      <a href="add_course.php" class="text-gray-700 hover:text-primary font-medium">📚 Courses</a>
      <a href="view_attendance.php" class="text-gray-700 hover:text-primary font-medium">📈 Reports</a>
    </div>
  </nav>

  <!-- main content -->
  <main class="container mx-auto px-6 py-12 flex-grow">
    
    <h2 class="text-2xl font-semibold text-primary text-center mb-10">Pending Student Registrations</h2>

    <?php echo $message; ?>

    <div class="bg-white rounded-xl shadow-md overflow-hidden">
      <div class="bg-accent text-white px-5 py-3">
        <h3 class="font-semibold">Pending Approvals (<?php echo count($pendingStudents); ?>)</h3>
      </div>

      <?php if (!empty($pendingStudents)): ?>
        <div class="overflow-x-auto">
          <table class="min-w-full">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-4 py-3 text-left text-sm font-semibold text-gray-600">Student ID</th>
                <th class="px-4 py-3 text-left text-sm font-semibold text-gray-600">Name</th>
                <th class="px-4 py-3 text-left text-sm font-semibold text-gray-600">Email</th>
                <th class="px-4 py-3 text-left text-sm font-semibold text-gray-600">Course</th>
                <th class="px-4 py-3 text-left text-sm font-semibold text-gray-600">Registered On</th>
                <th class="px-4 py-3 text-left text-sm font-semibold text-gray-600">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 text-sm">
              <?php foreach ($pendingStudents as $student): ?>
                <tr>
                  <td class="px-4 py-3 font-medium"><?php echo htmlspecialchars($student['student_id']); ?></td>
                  <td class="px-4 py-3"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                  <td class="px-4 py-3"><?php echo htmlspecialchars($student['email']); ?></td>
                  <td class="px-4 py-3"><?php echo htmlspecialchars($student['course_name']); ?> (Year <?php echo $student['year_level']; ?>)</td>
                  <td class="px-4 py-3"><?php echo date('M d, Y h:i A', strtotime($student['created_at'])); ?></td>
                  <td class="px-4 py-3">
                    <form method="POST" class="flex items-center gap-2">
                      <input type="hidden" name="user_id" value="<?php echo $student['user_id']; ?>">
                      <input type="text" name="notes" placeholder="Optional notes..." class="w-full px-2 py-1 border border-gray-300 rounded-md text-xs">
                      <button type="submit" name="action" value="approve" class="px-3 py-1 bg-green-500 text-white rounded hover:bg-green-600 text-xs font-semibold">Approve</button>
                      <button type="submit" name="action" value="reject" class="px-3 py-1 bg-red-500 text-white rounded hover:bg-red-600 text-xs font-semibold">Reject</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="px-6 py-10 text-center text-gray-500">
          <h4 class="text-lg font-medium mb-2">No Pending Registrations</h4>
          <p>There are no new student registrations that require approval at this time.</p>
        </div>
      <?php endif; ?>
    </div>

  </main>

  <!-- footer -->
  <footer class="bg-primary text-white text-center py-4">
  </footer>

</body>
</html>

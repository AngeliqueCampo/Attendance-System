<?php
require_once __DIR__ . '/../auth/session.php';
require_once __DIR__ . '/../class/admin_class.php';

// admin access
Session::requireAdmin();

$admin = new Admin();
$currentUser = Session::getCurrentUser();
$message = '';
$messageType = '';

// handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $excuse_id = $_POST['excuse_id'];
    $action = $_POST['action'];
    $admin_notes = $_POST['admin_notes'] ?? '';

    if ($admin->processExcuseLetter($excuse_id, $action, $admin_notes)) {
        $message = 'Excuse letter ' . ($action === 'approved' ? 'approved' : 'rejected') . ' successfully!';
        $messageType = 'success';
    } else {
        $message = 'Error processing excuse letter. Please try again.';
        $messageType = 'error';
    }
}

$pendingExcuses = $admin->getPendingExcuses();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Approve Excuse Letters - Admin Portal</title>
  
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
      <h1 class="text-3xl font-bold">Admin Portal</h1>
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
      <a href="approve_students.php" class="text-gray-700 hover:text-primary font-medium">✅ Account Registration</a>
      <a href="approve_excuses.php" class="text-primary font-semibold">📝 Excuse Requests</a>
      <a href="../attendance.php" class="text-gray-700 hover:text-primary font-medium">📊 Attendance</a>
      <a href="add_course.php" class="text-gray-700 hover:text-primary font-medium">📚 Courses</a>
      <a href="view_attendance.php" class="text-gray-700 hover:text-primary font-medium">📈 Reports</a>
    </div>
  </nav>

  <!-- main content -->
  <main class="container mx-auto px-6 py-12 flex-grow">

    <!-- page header -->
    <div class="mb-8">
      <h2 class="text-3xl font-bold text-primary mb-2 text-center">Excuse Letter Management</h2>
      <p class="text-gray-600 text-center">Review and process student excuse letters</p>
    </div>

    <!-- message display -->
    <?php if ($message): ?>
      <div class="mb-8">
        <div class="bg-white rounded-xl shadow-md overflow-hidden">
          <div class="p-4 <?php echo $messageType == 'success' ? 'bg-green-50 border-l-4 border-green-500' : 'bg-red-50 border-l-4 border-red-500'; ?>">
            <div class="flex items-center">
              <span class="text-2xl mr-3">
                <?php echo $messageType == 'success' ? '✅' : '❌'; ?>
              </span>
              <div>
                <p class="font-medium <?php echo $messageType == 'success' ? 'text-green-800' : 'text-red-800'; ?>">
                  <?php echo htmlspecialchars($message); ?>
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <!-- main content card -->
    <div class="bg-white rounded-xl shadow-md overflow-hidden">
      <div class="bg-accent text-white px-6 py-4">
        <div class="flex items-center justify-between">
          <h3 class="text-xl font-semibold flex items-center gap-2">
            📋 Pending Excuse Letters
          </h3>
          <span class="bg-white bg-opacity-20 px-3 py-1 rounded-full text-sm font-medium">
            <?php echo count($pendingExcuses); ?> items
          </span>
        </div>
      </div>

      <?php if (!empty($pendingExcuses)): ?>
        
        <!-- instructions -->
        <div class="p-6 bg-blue-50 border-b">
          <div class="flex items-start gap-3">
            <span class="text-blue-500 text-xl">💡</span>
            <div>
              <h4 class="font-medium text-blue-800 mb-1">Review Instructions</h4>
              <p class="text-sm text-blue-700">
                Click "View PDF" to examine the excuse letter, then approve or reject with optional notes. 
                Approved excuses will update the student's attendance status.
              </p>
            </div>
          </div>
        </div>

        <!-- table -->
        <div class="overflow-x-auto">
          <table class="min-w-full">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-6 py-4 text-left text-sm font-semibold text-gray-600">Student Information</th>
                <th class="px-6 py-4 text-left text-sm font-semibold text-gray-600">Details</th>
                <th class="px-6 py-4 text-left text-sm font-semibold text-gray-600">Submitted on</th>
                <th class="px-6 py-4 text-left text-sm font-semibold text-gray-600">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              <?php foreach ($pendingExcuses as $excuse):
                $student_name = htmlspecialchars($excuse['first_name'] . ' ' . $excuse['last_name']);
                $student_id = htmlspecialchars($excuse['student_id']);
                $absence_date = date('M d, Y', strtotime($excuse['absence_date']));
                $submitted_at = date('M d, Y h:i A', strtotime($excuse['uploaded_at']));
                $reason = htmlspecialchars($excuse['reason']);
                $file_path = htmlspecialchars($excuse['file_path']);
                $excuse_id = $excuse['id'];
              ?>
                <tr class="hover:bg-gray-50">
                  <!-- student info -->
                  <td class="px-6 py-4">
                    <div class="flex items-center gap-3">
                      <div class="w-10 h-10 bg-primary bg-opacity-10 rounded-full flex items-center justify-center">
                        <span class="text-primary font-semibold text-sm">
                          <?php echo strtoupper(substr($excuse['first_name'], 0, 1) . substr($excuse['last_name'], 0, 1)); ?>
                        </span>
                      </div>
                      <div>
                        <p class="font-semibold text-gray-900"><?php echo $student_name; ?></p>
                        <p class="text-sm text-gray-600">ID: <?php echo $student_id; ?></p>
                      </div>
                    </div>
                  </td>

                  <!-- absence details -->
                  <td class="px-6 py-4">
                    <div class="space-y-1">
                      <p class="font-medium text-gray-900"><?php echo $absence_date; ?></p>
                      <div class="max-w-xs">
                        <p class="text-sm text-gray-600 line-clamp-2" title="<?php echo $reason; ?>">
                          <?php echo strlen($reason) > 60 ? substr($reason, 0, 60) . '...' : $reason; ?>
                        </p>
                      </div>
                    </div>
                  </td>

                  <!-- submission info -->
                  <td class="px-6 py-4">
                    <div class="space-y-1">
                      <p class="text-sm font-medium text-gray-900"><?php echo $submitted_at; ?></p>
                      <span class="inline-flex px-2 py-1 text-xs font-medium bg-orange-100 text-orange-800 rounded-full">
                        Pending Review
                      </span>
                    </div>
                  </td>

                  <!-- actions -->
                  <td class="px-6 py-4">
                    <div class="space-y-3">
                      <!-- view pdf button -->
                      <div>
                        <a href="../<?php echo $file_path; ?>" 
                           target="_blank" 
                           class="inline-flex items-center gap-2 px-3 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 text-sm font-medium transition-colors">
                          <span>📄</span>
                          View PDF
                        </a>
                      </div>

                      <!-- approval form -->
                      <form method="POST" class="space-y-2">
                        <input type="hidden" name="excuse_id" value="<?php echo $excuse_id; ?>">
                        
                        <div>
                          <input type="text" 
                                 name="admin_notes" 
                                 placeholder="Optional notes for student..." 
                                 class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-primary focus:border-primary">
                        </div>
                        
                        <div class="flex gap-2">
                          <button type="submit" 
                                  name="action" 
                                  value="approved" 
                                  class="flex-1 px-3 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 text-sm font-semibold transition-colors flex items-center justify-center gap-1">
                            <span>✅</span>
                            Approve
                          </button>
                          <button type="submit" 
                                  name="action" 
                                  value="rejected" 
                                  class="flex-1 px-3 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 text-sm font-semibold transition-colors flex items-center justify-center gap-1">
                            <span>❌</span>
                            Reject
                          </button>
                        </div>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

      <?php else: ?>
        <!-- empty state -->
        <div class="px-6 py-16 text-center">
          <div class="max-w-md mx-auto">
            <div class="mb-6">
              <span class="text-6xl">📭</span>
            </div>
            <h4 class="text-xl font-semibold text-gray-800 mb-2">All Caught Up!</h4>
            <p class="text-gray-600 mb-6">
              There are no pending excuse letters that require your review at this time. 
              New submissions will appear here automatically.
            </p>
            <div class="flex justify-center gap-4">
              <a href="../attendance.php" 
                 class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-opacity-90 font-medium text-sm">
                View Attendance
              </a>
              <a href="admin__dashboard.php" 
                 class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 font-medium text-sm">
                Back to Dashboard
              </a>
            </div>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <!-- help section -->
    <div class="mt-8 bg-white rounded-xl shadow-md overflow-hidden">
      <div class="bg-gray-50 px-6 py-3 border-b">
        <h4 class="font-semibold text-gray-800 flex items-center gap-2">
          🛠️ Admin Guidelines
        </h4>
      </div>
      <div class="p-6">
        <div class="grid md:grid-cols-2 gap-8">
          <div>
            <h5 class="font-medium text-gray-800 mb-3">Approval Criteria</h5>
            <ul class="space-y-2 text-sm text-gray-600">
              <li class="flex items-start gap-2">
                <span class="text-green-500 mt-0.5">✓</span>
                Valid medical documentation or certificates
              </li>
              <li class="flex items-start gap-2">
                <span class="text-green-500 mt-0.5">✓</span>
                Family emergency with proper explanation
              </li>
              <li class="flex items-start gap-2">
                <span class="text-green-500 mt-0.5">✓</span>
                Official school or government activities
              </li>
              <li class="flex items-start gap-2">
                <span class="text-green-500 mt-0.5">✓</span>
                Clear, legible PDF documents
              </li>
            </ul>
          </div>
          <div>
            <h5 class="font-medium text-gray-800 mb-3">Best Practices</h5>
            <ul class="space-y-2 text-sm text-gray-600">
              <li class="flex items-start gap-2">
                <span class="text-blue-500 mt-0.5">•</span>
                Always review the PDF document thoroughly
              </li>
              <li class="flex items-start gap-2">
                <span class="text-blue-500 mt-0.5">•</span>
                Provide clear feedback in admin notes
              </li>
              <li class="flex items-start gap-2">
                <span class="text-blue-500 mt-0.5">•</span>
                Process requests within 48-72 hours
              </li>
              <li class="flex items-start gap-2">
                <span class="text-blue-500 mt-0.5">•</span>
                Be fair and consistent in decisions
              </li>
            </ul>
          </div>
        </div>
      </div>
    </div>

  </main>

  <!-- footer -->
  <footer class="bg-primary text-white text-center py-4">
    <p class="text-sm opacity-90">© 2024 School Management System - Admin Portal</p>
  </footer>

</body>
</html>
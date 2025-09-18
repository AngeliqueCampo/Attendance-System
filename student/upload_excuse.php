<?php
require_once __DIR__ . '/../auth/session.php';
require_once __DIR__ . '/../class/excuse_letter_class.php';
require_once __DIR__ . '/../class/attendance_class.php';

// student access
Session::requireStudent();

$currentUser = Session::getCurrentUser();
$studentId = Session::getCurrentStudentId();
$message = '';
$messageType = '';

$attendance_id = $_GET['attendance_id'] ?? null;
if (!$attendance_id) {
    header('Location: attendance_history.php');
    exit();
}

$attendanceObj = new Attendance();
$attendanceRecord = $attendanceObj->readById($attendance_id);

// Ensure the student owns this attendance record
if (!$attendanceRecord || $attendanceRecord['student_id'] !== $studentId) {
    header('Location: attendance_history.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $reason = $_POST['reason'];
    $file = $_FILES['excuse_letter'];

    // File validation
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $message = 'Error uploading file.';
        $messageType = 'error';
    } elseif ($file['size'] > 5 * 1024 * 1024) { // 5 MB limit
        $message = 'File is too large. Maximum size is 5MB.';
        $messageType = 'error';
    } elseif (mime_content_type($file['tmp_name']) !== 'application/pdf') {
        $message = 'Invalid file type. Only PDF files are allowed.';
        $messageType = 'error';
    } else {
        // Create a unique filename
        $uploadDir = __DIR__ . '/../uploads/';
        $filename = uniqid() . '-' . basename($file['name']);
        $filePath = $uploadDir . $filename;

        if (move_uploaded_file($file['tmp_name'], $filePath)) {
            $excuseLetterObj = new ExcuseLetter();
            $data = [
                'attendance_id' => $attendance_id,
                'student_id' => $studentId,
                'file_path' => 'uploads/' . $filename,
                'reason' => $reason
            ];

            if ($excuseLetterObj->createExcuseLetter($data)) {
                header('Location: attendance_history.php?upload_success=1');
                exit();
            } else {
                $message = 'Error saving excuse letter to the database.';
                $messageType = 'error';
            }
        } else {
            $message = 'Error moving uploaded file.';
            $messageType = 'error';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Upload Excuse Letter - Student Portal</title>
  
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
      <h1 class="text-3xl font-bold">Upload Excuse Letter</h1>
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
      <a href="dashboard.php" class="text-gray-700 hover:text-primary font-medium">🏠 Dashboard</a>
      <a href="attendance_history.php" class="text-primary font-semibold">📋 My Attendance</a>
    </div>
  </nav>

  <!-- main content -->
  <main class="container mx-auto px-6 py-12 flex-grow">

    <div class="max-w-4xl mx-auto">
      
      <!-- attendance info card -->
      <div class="bg-white rounded-xl shadow-md p-6 mb-8">
        <div class="bg-accent text-white px-5 py-3 -mx-6 -mt-6 rounded-t-xl mb-6">
          <h2 class="font-semibold flex items-center gap-2">
            📅 Attendance Record Details
          </h2>
        </div>
        
        <div class="grid md:grid-cols-3 gap-6">
          <div>
            <label class="block text-sm font-medium text-gray-600 mb-1">Date of Absence</label>
            <p class="text-lg font-semibold text-primary">
              <?php echo date('M d, Y', strtotime($attendanceRecord['date'])); ?>
            </p>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-600 mb-1">Current Status</label>
            <span class="px-3 py-1 bg-red-100 text-red-800 rounded-full text-sm font-medium">
              <?php echo htmlspecialchars($attendanceRecord['status']); ?>
            </span>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-600 mb-1">Remarks</label>
            <p class="text-gray-800">
              <?php echo htmlspecialchars($attendanceRecord['remarks'] ?: 'No remarks'); ?>
            </p>
          </div>
        </div>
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

      <!-- upload form -->
      <div class="bg-white rounded-xl shadow-md overflow-hidden">
        <div class="bg-accent text-white px-5 py-3">
          <h3 class="font-semibold flex items-center gap-2">
            📤 Submit Your Excuse Letter
          </h3>
        </div>
        
        <div class="p-8">
          <div class="mb-6">
            <div class="bg-blue-50 border-l-4 border-blue-500 p-4 rounded">
              <div class="flex items-start">
                <span class="text-blue-500 text-xl mr-3">ℹ️</span>
                <div>
                  <h4 class="font-medium text-blue-800 mb-1">Important Guidelines</h4>
                  <ul class="text-sm text-blue-700 space-y-1">
                    <li>• Upload only PDF files (maximum 5MB)</li>
                    <li>• Provide a clear and honest reason for your absence</li>
                    <li>• Your excuse letter will be reviewed by the administration</li>
                  </ul>
                </div>
              </div>
            </div>
          </div>

          <form method="POST" enctype="multipart/form-data" class="space-y-8">
            
            <!-- reason section -->
            <div>
              <label for="reason" class="block text-sm font-semibold text-gray-700 mb-3">
                Reason for Absence <span class="text-red-500">*</span>
              </label>
              <textarea 
                id="reason" 
                name="reason" 
                rows="4" 
                required 
                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary transition-colors resize-none" 
                placeholder="Please provide a brief explanation of your absence."
              ></textarea>
            </div>

            <!-- file upload section -->
            <div>
              <label for="excuse_letter" class="block text-sm font-semibold text-gray-700 mb-3">
                Excuse Letter Document <span class="text-red-500">*</span>
              </label>
              <div class="border-2 border-dashed border-gray-300 rounded-lg p-6 text-center hover:border-primary transition-colors">
                <div class="mb-4">
                  <span class="text-4xl">📄</span>
                </div>
                <input 
                  type="file" 
                  id="excuse_letter" 
                  name="excuse_letter" 
                  accept=".pdf" 
                  required 
                  class="w-full text-sm text-gray-500 file:mr-4 file:py-3 file:px-6 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-primary file:text-white hover:file:bg-opacity-90 file:cursor-pointer cursor-pointer"
                >
                <p class="text-xs text-gray-500 mt-2">PDF files only, maximum 5MB</p>
              </div>
            </div>

            <!-- action buttons -->
            <div class="flex items-center gap-4 pt-4 border-t border-gray-200">
              <button 
                type="submit" 
                class="bg-primary text-white px-8 py-3 rounded-lg hover:bg-opacity-90 font-semibold transition-all transform hover:scale-105 flex items-center gap-2"
              >
                <span>📤</span>
                Submit for Review
              </button>
              <a 
                href="attendance_history.php" 
                class="px-8 py-3 rounded-lg border border-gray-300 hover:bg-gray-50 font-medium transition-colors flex items-center gap-2"
              >
                <span>↩️</span>
                Back to Attendance
              </a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </main>

  <!-- footer -->
  <footer class="bg-primary text-white text-center py-4">
    <p class="text-sm opacity-90">© 2024 School Management System</p>
  </footer>

</body>
</html>
<?php
// Use the existing database connection from config.php instead of creating a new one
require_once 'config.php';

$user_id = $_SESSION['user_id'] ?? null;

// Redirect if not logged in
if (!$user_id) {
    header("Location: index.php");
    exit();
}

date_default_timezone_set('Asia/Manila');

// Get submission deadline from active settings
$deadline = null;
$formatted_deadline = "Not set";
$deadline_query = $con->prepare("SELECT submission_deadline FROM settings WHERE is_active = 1 ORDER BY submission_deadline DESC LIMIT 1");
if ($deadline_query) {
    $deadline_query->execute();
    $result = $deadline_query->get_result();
    if ($row = $result->fetch_assoc()) {
        $deadline = strtotime($row['submission_deadline']);
        $formatted_deadline = date("F j, Y g:i A", $deadline);
    }
    $deadline_query->close();
}

// Pagination setup
$per_page = 3;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $per_page;

// Get total number of submissions for pagination
$total_assessments = 0;
$count_stmt = $con->prepare("SELECT COUNT(*) as total FROM assessments WHERE user_id = ?");
if ($count_stmt) {
    $count_stmt->bind_param("i", $user_id);
    $count_stmt->execute();
    $count_result = $count_stmt->get_result();
    if ($row = $count_result->fetch_assoc()) {
        $total_assessments = $row['total'];
    }
    $count_stmt->close();
}

$total_pages = ceil($total_assessments / $per_page);

// Fetch paginated submissions
$assessments = [];
if ($total_assessments > 0) {
    $stmt = $con->prepare("SELECT * FROM assessments WHERE user_id = ? ORDER BY created_at DESC LIMIT ? OFFSET ?");
    if ($stmt) {
        $stmt->bind_param("iii", $user_id, $per_page, $offset);
        $stmt->execute();
        $result = $stmt->get_result();
        $assessments = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
}

// Determine overall status
$status = "No Submission";
$status_color = "text-red-600";

if (!empty($assessments)) {
    $latest_submission = strtotime($assessments[0]['created_at']);
    if ($deadline) {
        $status = $latest_submission <= $deadline ? "On Time" : "Late";
        $status_color = $latest_submission <= $deadline ? "text-green-600" : "text-yellow-600";
    } else {
        $status = "Submitted";
        $status_color = "text-blue-600";
    }
}
?>

<div class="max-w-full">
  <div class="mb-6">
    <h2 class="text-xl font-bold text-gray-800 mb-2">My Assessment Submissions</h2>
    <div class="flex flex-wrap items-center gap-4 mt-2">
      <div class="text-sm text-gray-600 bg-gray-50 px-3 py-1.5 rounded-lg">
        <span class="font-medium">Status:</span>
        <span class="<?= htmlspecialchars($status_color) ?> font-semibold ml-1"><?= htmlspecialchars($status) ?></span>
      </div>
      <?php if ($deadline): ?>
      <div class="text-sm text-gray-600 bg-gray-50 px-3 py-1.5 rounded-lg">
        <span class="font-medium">Deadline:</span>
        <span class="font-semibold ml-1"><?= htmlspecialchars($formatted_deadline) ?></span>
      </div>
      <?php endif; ?>
      <div class="text-sm text-gray-600 bg-gray-50 px-3 py-1.5 rounded-lg">
        <span class="font-medium">Total Submissions:</span>
        <span class="font-semibold ml-1"><?= $total_assessments ?></span>
      </div>
    </div>
  </div>

  <?php if (!empty($assessments)): ?>
    <div class="space-y-4">
      <?php foreach ($assessments as $index => $entry): ?>
        <?php
        // Safely decode JSON data
        $training = [];
        $skills = [];
        
        if (!empty($entry['training_history'])) {
            $decoded_training = json_decode($entry['training_history'], true);
            $training = is_array($decoded_training) ? $decoded_training : [];
        }
        
        if (!empty($entry['desired_skills'])) {
            $decoded_skills = json_decode($entry['desired_skills'], true);
            $skills = is_array($decoded_skills) ? $decoded_skills : [];
        }
        
        $created_at = strtotime($entry['created_at']);
        $formatted_date = date("F j, Y g:i A", $created_at);
        
        $submission_status = "Submitted";
        $status_class = "bg-blue-100 text-blue-800";
        
        if ($deadline) {
            $submission_status = $created_at <= $deadline ? "On Time" : "Late";
            $status_class = $created_at <= $deadline ? "bg-green-100 text-green-800" : "bg-yellow-100 text-yellow-800";
        }
        
        // Calculate assessment number
        $assessment_number = $total_assessments - (($page - 1) * $per_page + $index);
        ?>
        
        <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100 hover:shadow-md transition-shadow duration-200">
          <div class="flex flex-col md:flex-row md:items-center justify-between mb-4 gap-3">
            <div class="flex items-center gap-3">
              <div class="w-10 h-10 rounded-lg bg-blue-50 flex items-center justify-center">
                <span class="font-bold text-blue-600">#<?= $assessment_number ?></span>
              </div>
              <div>
                <h3 class="font-semibold text-gray-800">Assessment Submission</h3>
                <span class="inline-block px-3 py-1 rounded-full text-xs font-medium <?= htmlspecialchars($status_class) ?> mt-1">
                  <?= htmlspecialchars($submission_status) ?>
                </span>
              </div>
            </div>
            <div class="text-sm text-gray-500 flex items-center gap-2">
              <i class="ri-calendar-line"></i>
              <?= htmlspecialchars($formatted_date) ?>
            </div>
          </div>
          
          <div class="grid md:grid-cols-2 gap-6 mt-4">
            <!-- Training History -->
            <div>
              <h4 class="font-bold text-gray-700 mb-3 flex items-center text-sm uppercase tracking-wider">
                <i class="ri-history-line mr-2 text-blue-500"></i>
                Training History
              </h4>
              <?php if (!empty($training)): ?>
                <div class="space-y-3">
                  <?php foreach ($training as $t): ?>
                    <?php
                    $date = $t['date'] ?? '';
                    $start = $t['start_time'] ?? '';
                    $end = $t['end_time'] ?? '';
                    $duration = $t['duration'] ?? '';
                    $title = $t['training'] ?? 'No title';
                    $venue = $t['venue'] ?? 'N/A';

                    $formattedDate = $date ? date("F j, Y", strtotime($date)) : 'N/A';
                    $formattedStart = $start ? date("g:i A", strtotime($start)) : 'N/A';
                    $formattedEnd = $end ? date("g:i A", strtotime($end)) : 'N/A';
                    ?>
                    <div class="border-l-3 border-blue-400 pl-4 py-2 bg-blue-50/50 rounded-r">
                      <div class="font-medium text-gray-800 text-sm"><?= htmlspecialchars($title) ?></div>
                      <div class="text-xs text-gray-600 mt-1 space-y-1">
                        <div class="flex items-center gap-2">
                          <i class="ri-map-pin-line text-xs"></i>
                          <span><?= htmlspecialchars($venue) ?></span>
                        </div>
                        <div class="flex items-center gap-2">
                          <i class="ri-calendar-event-line text-xs"></i>
                          <span><?= htmlspecialchars($formattedDate) ?></span>
                        </div>
                        <div class="flex items-center gap-2">
                          <i class="ri-time-line text-xs"></i>
                          <span><?= htmlspecialchars($formattedStart) ?> - <?= htmlspecialchars($formattedEnd) ?></span>
                          <?php if ($duration): ?>
                            <span class="text-gray-500">•</span>
                            <span><?= htmlspecialchars($duration) ?></span>
                          <?php endif; ?>
                        </div>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php else: ?>
                <p class="text-gray-500 text-sm italic">No training history recorded</p>
              <?php endif; ?>
            </div>
            
            <!-- Desired Skills & Comments -->
            <div class="space-y-4">
              <div>
                <h4 class="font-bold text-gray-700 mb-3 flex items-center text-sm uppercase tracking-wider">
                  <i class="ri-target-line mr-2 text-green-500"></i>
                  Desired Training Courses
                </h4>
                <?php if (!empty($skills)): ?>
                  <ul class="space-y-2">
                    <?php foreach ($skills as $skill): ?>
                      <li class="flex items-start gap-2">
                        <i class="ri-checkbox-circle-line text-green-500 mt-0.5 text-sm"></i>
                        <span class="text-gray-700 text-sm"><?= htmlspecialchars($skill) ?></span>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                <?php else: ?>
                  <p class="text-gray-700 text-sm"><?= nl2br(htmlspecialchars($entry['desired_skills'] ?? 'No desired courses specified')) ?></p>
                <?php endif; ?>
              </div>
              
              <div>
                <h4 class="font-bold text-gray-700 mb-3 flex items-center text-sm uppercase tracking-wider">
                  <i class="ri-message-3-line mr-2 text-purple-500"></i>
                  Comments & Suggestions
                </h4>
                <div class="bg-gray-50 rounded-lg p-4">
                  <p class="text-gray-700 text-sm"><?= nl2br(htmlspecialchars($entry['comments'] ?? 'No comments provided')) ?></p>
                </div>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div class="flex items-center justify-center gap-2 mt-8">
      <?php if ($page > 1): ?>
        <a href="?page=<?= $page - 1 ?>" 
           class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors flex items-center gap-2">
          <i class="ri-arrow-left-s-line"></i>
          Previous
        </a>
      <?php else: ?>
        <span class="px-4 py-2 bg-gray-100 border border-gray-200 rounded-lg text-gray-400 flex items-center gap-2">
          <i class="ri-arrow-left-s-line"></i>
          Previous
        </span>
      <?php endif; ?>
      
      <div class="flex items-center gap-1">
        <?php 
        $start_page = max(1, $page - 2);
        $end_page = min($total_pages, $page + 2);
        
        if ($start_page > 1): ?>
          <a href="?page=1" class="px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-100">1</a>
          <?php if ($start_page > 2): ?>
            <span class="px-2 text-gray-400">...</span>
          <?php endif; ?>
        <?php endif; ?>
        
        <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
          <a href="?page=<?= $i ?>" 
             class="px-3 py-2 rounded-lg <?= $i == $page ? 'bg-blue-600 text-white' : 'text-gray-700 hover:bg-gray-100' ?>">
            <?= $i ?>
          </a>
        <?php endfor; ?>
        
        <?php if ($end_page < $total_pages): ?>
          <?php if ($end_page < $total_pages - 1): ?>
            <span class="px-2 text-gray-400">...</span>
          <?php endif; ?>
          <a href="?page=<?= $total_pages ?>" class="px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-100"><?= $total_pages ?></a>
        <?php endif; ?>
      </div>
      
      <?php if ($page < $total_pages): ?>
        <a href="?page=<?= $page + 1 ?>" 
           class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors flex items-center gap-2">
          Next
          <i class="ri-arrow-right-s-line"></i>
        </a>
      <?php else: ?>
        <span class="px-4 py-2 bg-gray-100 border border-gray-200 rounded-lg text-gray-400 flex items-center gap-2">
          Next
          <i class="ri-arrow-right-s-line"></i>
        </span>
      <?php endif; ?>
    </div>
    <?php endif; ?>
    
  <?php else: ?>
    <div class="bg-white rounded-xl p-8 text-center border border-gray-100">
      <div class="w-20 h-20 rounded-full bg-blue-50 flex items-center justify-center mx-auto mb-4">
        <i class="ri-file-list-3-line text-3xl text-blue-400"></i>
      </div>
      <h3 class="text-lg font-medium text-gray-700 mb-2">No assessment submissions yet</h3>
      <p class="text-gray-500 text-sm mb-4">Complete your first training needs assessment to see your submissions here.</p>
      <?php if (isset($_SESSION['user_id']) && !empty($deadline)): ?>
        <a href="#assessmentFormWrapper" 
           class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors text-sm">
          Take Assessment Now
        </a>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>

<style>
  .assessment-summary-container {
    scrollbar-width: thin;
    scrollbar-color: #3b82f6 #f1f1f1;
  }
  
  .assessment-summary-container::-webkit-scrollbar {
    height: 6px;
  }
  
  .assessment-summary-container::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 3px;
  }
  
  .assessment-summary-container::-webkit-scrollbar-thumb {
    background: #3b82f6;
    border-radius: 3px;
  }
  
  .assessment-summary-container::-webkit-scrollbar-thumb:hover {
    background: #2563eb;
  }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
  // Handle pagination links
  const paginationLinks = document.querySelectorAll('.pagination a');
  paginationLinks.forEach(link => {
    link.addEventListener('click', function(e) {
      e.preventDefault();
      const page = this.getAttribute('href').split('page=')[1];
      loadAssessmentPage(page);
    });
  });

  function loadAssessmentPage(page) {
    // You can implement AJAX pagination here if needed
    // For now, just follow the link
    window.location.href = '?page=' + page;
  }
});
</script>
<?php
// This file should be included, not accessed directly
// No need to start session as it's already started in user_page.php

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    die('Access denied. Please login first.');
}

// Initialize CSRF token if not exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get current deadline ID
$currentDeadlineId = null;
try {
    if ($con && !$con->connect_error) {
        $deadline_query = $con->prepare("SELECT id FROM settings WHERE is_active = 1 ORDER BY submission_deadline DESC LIMIT 1");
        if ($deadline_query) {
            $deadline_query->execute();
            $result = $deadline_query->get_result();
            if ($row = $result->fetch_assoc()) {
                $currentDeadlineId = $row['id'] ?? null;
            }
            $deadline_query->close();
        }
    }
} catch (Exception $e) {
    error_log("Error getting deadline: " . $e->getMessage());
}
?>

<div class="max-w-5xl mx-auto bg-white rounded-2xl shadow-xl p-6 md:p-10">
  <h1 class="text-3xl font-bold text-center text-blue-700 mb-8">Training Needs Assessment</h1>

  <form id="assessmentForm" method="POST" action="save_assessment.php">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
    <input type="hidden" name="deadline_id" value="<?= htmlspecialchars($currentDeadlineId ?? '') ?>">
    
    <!-- Hidden fields for print data -->
    <input type="hidden" id="print-training-data" name="print_training_data" value="">
    <input type="hidden" id="print-desired-skills" name="print_desired_skills" value="">
    <input type="hidden" id="print-comments" name="print_comments" value="">
    
    <!-- Past Trainings -->
    <section class="print-section">
      <h2 class="text-xl font-semibold text-gray-800 mb-2">Please list all the trainings attended for the last three years.</h2>
      <p class="text-sm text-gray-600 mb-6">
        Trainings listed: <span id="training-count" class="font-semibold text-gray-800">0</span>
      </p>

      <div class="overflow-x-auto rounded-xl border border-gray-300 shadow-sm bg-white">
        <table id="training-table" class="w-full text-sm text-gray-700">
          <thead>
            <tr class="bg-gray-50">
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Date</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Start Time</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">End Time</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Duration</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Training</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Venue</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase no-print">Actions</th>
            </tr>
          </thead>
          <tbody id="training-body" class="divide-y divide-gray-200">
            <!-- Training rows will be inserted dynamically -->
          </tbody>
        </table>
      </div>

      <div class="mt-6 no-print">
        <button type="button" id="add-entry" class="px-6 py-2 bg-blue-600 text-white rounded-lg text-sm hover:bg-blue-700 transition-all flex items-center gap-2">
          <i class="ri-add-line"></i>
          Add Training Entry
        </button>
        <p class="text-xs text-gray-500 mt-2">Add all trainings you've attended in the last 3 years</p>
      </div>
    </section>

    <!-- Additional Training and Comments -->
    <div class="mt-10 space-y-6 print-section">
      <div>
        <h2 class="text-lg font-medium text-gray-900 mb-2 flex items-center gap-2">
          <i class="ri-target-line text-blue-500"></i>
          Other relevant training courses you want to attend
        </h2>
        <textarea id="desired_skills" name="desired_skills" rows="4" class="w-full border border-gray-300 rounded-lg p-3 shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="Enter training courses you wish to attend in the future..."></textarea>
        <p class="text-xs text-gray-500 mt-1">List one training per line or separate with commas</p>
      </div>

      <div>
        <h2 class="text-lg font-medium text-gray-900 mb-2 flex items-center gap-2">
          <i class="ri-message-3-line text-blue-500"></i>
          Comments/Suggestions
        </h2>
        <textarea id="comments" name="comments" rows="4" class="w-full border border-gray-300 rounded-lg p-3 shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="Your comments or suggestions here..."></textarea>
        <p class="text-xs text-gray-500 mt-1">Any additional feedback or suggestions for training programs</p>
      </div>
    </div>

    <!-- Submit Buttons -->
    <div class="mt-8 flex flex-col sm:flex-row gap-3 no-print">
      <button type="button" id="print-btn" class="px-5 py-2.5 bg-green-600 text-white rounded-lg text-sm hover:bg-green-700 transition flex items-center justify-center gap-2">
        <i class="ri-printer-line"></i>
        Print/PDF
      </button>
      <button type="submit" id="submit-btn" class="px-5 py-2.5 bg-blue-600 text-white rounded-lg text-sm hover:bg-blue-700 transition flex items-center justify-center gap-2">
        <i class="ri-send-plane-line"></i>
        Submit Assessment
      </button>
      <button type="button" id="reset-btn" class="px-5 py-2.5 bg-gray-600 text-white rounded-lg text-sm hover:bg-gray-700 transition flex items-center justify-center gap-2">
        <i class="ri-refresh-line"></i>
        Reset Form
      </button>
    </div>
    
    <div class="mt-4 text-xs text-gray-500">
      <p><i class="ri-information-line mr-1"></i> All fields are required for each training entry</p>
    </div>
  </form>
</div>

<!-- Submit Confirmation Modal -->
<div id="submit-confirmation-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 hidden no-print">
  <div class="bg-white p-6 rounded-xl shadow-xl max-w-sm w-full mx-4">
    <div class="flex items-center gap-3 mb-4">
      <div class="w-12 h-12 rounded-full bg-blue-100 flex items-center justify-center">
        <i class="ri-question-line text-blue-600 text-xl"></i>
      </div>
      <div>
        <h2 class="text-lg font-semibold text-gray-800">Ready to submit?</h2>
        <p class="text-sm text-gray-600">Please review your entries before submitting.</p>
      </div>
    </div>
    <div id="modal-content" class="mb-4">
      <p class="text-sm text-gray-700">Your assessment will be submitted and cannot be edited.</p>
    </div>
    <div class="flex justify-end gap-2">
      <button id="cancel-submit" type="button" class="px-4 py-2 bg-gray-300 text-gray-800 rounded-lg hover:bg-gray-400 transition">Cancel</button>
      <button id="confirm-submit" type="button" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">Confirm Submit</button>
    </div>
  </div>
</div>

<!-- Success Notification -->
<div id="success-notification" class="fixed top-6 right-6 bg-green-500 text-white px-6 py-3 rounded-lg shadow-xl hidden z-50 no-print transform transition-transform duration-300 translate-x-full">
  <div class="flex items-center gap-3">
    <div class="w-8 h-8 rounded-full bg-green-400 flex items-center justify-center">
      <i class="ri-check-line text-white"></i>
    </div>
    <div>
      <p class="font-medium">Assessment submitted successfully!</p>
      <p class="text-xs text-green-100">Redirecting to dashboard...</p>
    </div>
  </div>
</div>

<!-- Error Notification -->
<div id="error-notification" class="fixed top-6 right-6 bg-red-500 text-white px-6 py-3 rounded-lg shadow-xl hidden z-50 no-print transform transition-transform duration-300 translate-x-full">
  <div class="flex items-center gap-3">
    <div class="w-8 h-8 rounded-full bg-red-400 flex items-center justify-center">
      <i class="ri-close-line text-white"></i>
    </div>
    <div>
      <p class="font-medium">Error!</p>
      <p id="error-message" class="text-sm">Something went wrong.</p>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const tableBody = document.getElementById('training-body');
  const addEntryBtn = document.getElementById('add-entry');
  const trainingCount = document.getElementById('training-count');
  const submitBtn = document.getElementById('submit-btn');
  const printBtn = document.getElementById('print-btn');
  const resetBtn = document.getElementById('reset-btn');
  const form = document.getElementById('assessmentForm');
  const modal = document.getElementById('submit-confirmation-modal');
  const confirmBtn = document.getElementById('confirm-submit');
  const cancelBtn = document.getElementById('cancel-submit');
  const desiredSkillsInput = document.getElementById('desired_skills');
  const commentsInput = document.getElementById('comments');
  const printTrainingData = document.getElementById('print-training-data');
  const printDesiredSkills = document.getElementById('print-desired-skills');
  const printComments = document.getElementById('print-comments');
  const errorNotification = document.getElementById('error-notification');
  const errorMessage = document.getElementById('error-message');
  const successNotification = document.getElementById('success-notification');

  let entryCounter = 0;

  function formatDuration(minutes) {
    if (isNaN(minutes) || minutes <= 0) return '0 minutes';
    
    const hrs = Math.floor(minutes / 60);
    const mins = minutes % 60;
    
    if (hrs > 0 && mins > 0) {
      return `${hrs} hour${hrs > 1 ? 's' : ''} ${mins} minute${mins > 1 ? 's' : ''}`;
    } else if (hrs > 0) {
      return `${hrs} hour${hrs > 1 ? 's' : ''}`;
    } else {
      return `${mins} minute${mins > 1 ? 's' : ''}`;
    }
  }

  function calculateDuration(row) {
    const startInput = row.querySelector('.start-time');
    const endInput = row.querySelector('.end-time');
    const durationField = row.querySelector('.duration');

    if (!startInput || !endInput || !durationField) return;

    const start = startInput.value;
    const end = endInput.value;

    if (start && end) {
      const startTime = new Date(`1970-01-01T${start}:00`);
      const endTime = new Date(`1970-01-01T${end}:00`);
      
      if (endTime <= startTime) {
        durationField.value = 'Invalid time';
        durationField.classList.add('text-red-500');
        return;
      }
      
      const diffMs = endTime - startTime;
      const minutes = Math.floor(diffMs / 60000);
      
      durationField.value = formatDuration(minutes);
      durationField.classList.remove('text-red-500');
    } else {
      durationField.value = '';
    }
  }

  function updateCount() {
    const total = tableBody.querySelectorAll('tr.training-row').length;
    trainingCount.textContent = total;
  }

  function updatePrintData() {
    const trainingRows = tableBody.querySelectorAll('tr.training-row');
    const trainingData = [];
    
    trainingRows.forEach(row => {
      const date = row.querySelector('input[name*="date"]')?.value;
      const start = row.querySelector('input[name*="start_time"]')?.value;
      const end = row.querySelector('input[name*="end_time"]')?.value;
      const duration = row.querySelector('input[name*="duration"]')?.value;
      const training = row.querySelector('textarea[name*="training"]')?.value;
      const venue = row.querySelector('textarea[name*="venue"]')?.value;
      
      if (date || training) {
        trainingData.push({
          date: date || '',
          start_time: start || '',
          end_time: end || '',
          duration: duration || '',
          training: training || '',
          venue: venue || ''
        });
      }
    });
    
    printTrainingData.value = JSON.stringify(trainingData);
    printDesiredSkills.value = desiredSkillsInput.value;
    printComments.value = commentsInput.value;
  }

  function addTrainingEntry() {
    entryCounter++;
    const rowId = `entry-${entryCounter}`;

    const row = document.createElement('tr');
    row.classList.add('training-row', 'hover:bg-gray-50');
    row.setAttribute('data-id', rowId);
    
    row.innerHTML = `
      <td class="px-4 py-3">
        <input type="date" 
               name="training_history[${rowId}][date]" 
               max="${new Date().toISOString().split('T')[0]}"
               class="date-input w-full border border-gray-300 rounded-md px-3 py-2 text-sm shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500" 
               required />
      </td>
      <td class="px-4 py-3">
        <input type="time" 
               name="training_history[${rowId}][start_time]" 
               class="start-time w-full border border-gray-300 rounded-md px-3 py-2 text-sm shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500" 
               required />
      </td>
      <td class="px-4 py-3">
        <input type="time" 
               name="training_history[${rowId}][end_time]" 
               class="end-time w-full border border-gray-300 rounded-md px-3 py-2 text-sm shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500" 
               required />
      </td>
      <td class="px-4 py-3">
        <input type="text" 
               name="training_history[${rowId}][duration]" 
               readonly 
               class="duration w-full border border-gray-300 bg-gray-100 rounded-md px-3 py-2 text-sm shadow-inner" 
               placeholder="Auto-calculated" />
      </td>
      <td class="px-4 py-3">
        <textarea name="training_history[${rowId}][training]" 
                  rows="2" 
                  class="training-input w-full border border-gray-300 rounded-md px-3 py-2 text-sm resize-none shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500" 
                  placeholder="Training title"
                  required></textarea>
      </td>
      <td class="px-4 py-3">
        <textarea name="training_history[${rowId}][venue]" 
                  rows="2" 
                  class="venue-input w-full border border-gray-300 rounded-md px-3 py-2 text-sm resize-none shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500" 
                  placeholder="Venue location"
                  required></textarea>
      </td>
      <td class="px-4 py-3 text-center no-print">
        <button type="button" 
                class="delete-btn text-gray-400 hover:text-red-500 transition-colors p-1 rounded-full hover:bg-red-50"
                title="Delete this entry">
          <i class="ri-delete-bin-line text-lg"></i>
        </button>
      </td>
    `;

    tableBody.appendChild(row);
    
    // Add event listeners for time inputs
    const startInput = row.querySelector('.start-time');
    const endInput = row.querySelector('.end-time');
    
    if (startInput && endInput) {
      startInput.addEventListener('change', () => calculateDuration(row));
      endInput.addEventListener('change', () => calculateDuration(row));
    }
    
    // Add event listeners for all inputs
    row.querySelectorAll('input, textarea').forEach(input => {
      input.addEventListener('input', updatePrintData);
      input.addEventListener('change', updatePrintData);
    });
    
    updateCount();
    updatePrintData();
  }

  // Add initial entry
  addTrainingEntry();

  // Event Listeners
  addEntryBtn.addEventListener('click', addTrainingEntry);

  tableBody.addEventListener('click', (e) => {
    if (e.target.closest('.delete-btn')) {
      const row = e.target.closest('tr.training-row');
      if (row) {
        row.remove();
        updateCount();
        updatePrintData();
      }
    }
  });

  desiredSkillsInput.addEventListener('input', updatePrintData);
  commentsInput.addEventListener('input', updatePrintData);

  printBtn.addEventListener('click', (e) => {
    e.preventDefault();
    if (validateForm(true)) {
      updatePrintData();
      form.action = "Training Needs Assessment Form_pdf.php";
      form.target = "_blank";
      form.submit();
      // Reset form action and target
      setTimeout(() => {
        form.action = "save_assessment.php";
        form.target = "_self";
      }, 100);
    }
  });

  resetBtn.addEventListener('click', () => {
    if (confirm('Are you sure you want to reset the form? All data will be lost.')) {
      tableBody.innerHTML = '';
      desiredSkillsInput.value = '';
      commentsInput.value = '';
      entryCounter = 0;
      addTrainingEntry();
      updatePrintData();
    }
  });

  function validateForm(forPrint = false) {
    let isValid = true;
    let errorMsg = '';
    
    // Validate training entries
    const trainingRows = tableBody.querySelectorAll('tr.training-row');
    
    if (trainingRows.length === 0) {
      errorMsg = 'Please add at least one training entry';
      isValid = false;
    } else {
      trainingRows.forEach((row, index) => {
        const date = row.querySelector('input[name*="date"]')?.value;
        const startTime = row.querySelector('input[name*="start_time"]')?.value;
        const endTime = row.querySelector('input[name*="end_time"]')?.value;
        const training = row.querySelector('textarea[name*="training"]')?.value.trim();
        const venue = row.querySelector('textarea[name*="venue"]')?.value.trim();
        const duration = row.querySelector('.duration')?.value;
        
        if (!forPrint) {
          // For submission, all fields are required
          if (!date || !startTime || !endTime || !training || !venue) {
            errorMsg = `Please complete all fields for training entry #${index + 1}`;
            isValid = false;
            return;
          }
          
          // Check if duration is invalid
          if (duration === 'Invalid time') {
            errorMsg = `Please check start and end times for training entry #${index + 1}`;
            isValid = false;
            return;
          }
          
          // Validate date is not in the future
          const today = new Date();
          today.setHours(0, 0, 0, 0);
          const trainingDate = new Date(date);
          if (trainingDate > today) {
            errorMsg = `Training date cannot be in the future for entry #${index + 1}`;
            isValid = false;
            return;
          }
        } else {
          // For print, at least training title is required
          if (!training) {
            errorMsg = `Please enter training title for entry #${index + 1}`;
            isValid = false;
            return;
          }
        }
      });
    }
    
    // Check if at least one field is filled (for print)
    if (forPrint && isValid) {
      const hasTraining = trainingRows.length > 0;
      const hasDesiredSkills = desiredSkillsInput.value.trim().length > 0;
      const hasComments = commentsInput.value.trim().length > 0;
      
      if (!hasTraining && !hasDesiredSkills && !hasComments) {
        errorMsg = 'Please add at least one training entry, desired skill, or comment';
        isValid = false;
      }
    }
    
    if (!isValid) {
      showError(errorMsg);
      // Scroll to the error
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }
    
    return isValid;
  }

  function showError(message) {
    errorMessage.textContent = message;
    errorNotification.classList.remove('hidden', 'translate-x-full');
    errorNotification.classList.add('translate-x-0');
    
    setTimeout(() => {
      errorNotification.classList.add('translate-x-full');
      setTimeout(() => {
        errorNotification.classList.add('hidden');
        errorNotification.classList.remove('translate-x-0');
      }, 300);
    }, 5000);
  }

  function showSuccess() {
    successNotification.classList.remove('hidden', 'translate-x-full');
    successNotification.classList.add('translate-x-0');
    
    setTimeout(() => {
      successNotification.classList.add('translate-x-full');
      setTimeout(() => {
        successNotification.classList.add('hidden');
        successNotification.classList.remove('translate-x-0');
      }, 300);
    }, 3000);
  }

  function submitAssessment() {
    if (!validateForm()) return;

    updatePrintData();
    
    const formData = new FormData(form);
    
    // Show loading state
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="ri-loader-4-line animate-spin"></i> Submitting...';
    
    fetch('save_assessment.php', {
      method: 'POST',
      body: formData
    })
    .then(response => {
      if (!response.ok) {
        throw new Error(`HTTP error! status: ${response.status}`);
      }
      return response.json();
    })
    .then(data => {
      if (data.success) {
        modal.classList.add('hidden');
        showSuccess();
        
        if (data.redirect) {
          setTimeout(() => {
            window.location.href = data.redirect;
          }, 2000);
        } else {
          // Reload page after 2 seconds
          setTimeout(() => {
            window.location.reload();
          }, 2000);
        }
      } else {
        throw new Error(data.error || 'Submission failed. Please try again.');
      }
    })
    .catch(error => {
      console.error('Error:', error);
      showError(error.message || 'Error submitting assessment. Please try again.');
      
      // Reset button state
      submitBtn.disabled = false;
      submitBtn.innerHTML = '<i class="ri-send-plane-line"></i> Submit Assessment';
    });
  }

  // Show modal on Submit button click
  submitBtn.addEventListener('click', (e) => {
    e.preventDefault();
    if (validateForm()) {
      // Update modal content with summary
      const trainingCount = tableBody.querySelectorAll('tr.training-row').length;
      const desiredSkills = desiredSkillsInput.value.trim();
      const comments = commentsInput.value.trim();
      
      let summary = `<div class="text-sm text-gray-700 space-y-2">
        <p><span class="font-medium">Training Entries:</span> ${trainingCount}</p>`;
      
      if (desiredSkills) {
        summary += `<p><span class="font-medium">Desired Courses:</span> ${desiredSkills.split('\n').length} entered</p>`;
      }
      
      if (comments) {
        summary += `<p><span class="font-medium">Comments:</span> Provided</p>`;
      }
      
      summary += '</div>';
      
      document.getElementById('modal-content').innerHTML = summary;
      modal.classList.remove('hidden');
    }
  });

  // Confirm modal submit
  confirmBtn.addEventListener('click', submitAssessment);

  // Cancel modal
  cancelBtn.addEventListener('click', () => {
    modal.classList.add('hidden');
    submitBtn.disabled = false;
    submitBtn.innerHTML = '<i class="ri-send-plane-line"></i> Submit Assessment';
  });

  // Close modal on outside click
  modal.addEventListener('click', (e) => {
    if (e.target === modal) {
      modal.classList.add('hidden');
      submitBtn.disabled = false;
      submitBtn.innerHTML = '<i class="ri-send-plane-line"></i> Submit Assessment';
    }
  });

  // Handle Enter key in form (prevent accidental submission)
  form.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && e.target.tagName !== 'TEXTAREA') {
      e.preventDefault();
    }
  });

  // Initial update of print data
  updatePrintData();
});
</script>

<style>
.print-section {
  page-break-inside: avoid;
}

@media print {
  .no-print {
    display: none !important;
  }
  
  #training-table {
    border-collapse: collapse;
  }
  
  #training-table th,
  #training-table td {
    border: 1px solid #ddd;
    padding: 8px;
  }
  
  body {
    font-size: 12pt;
    line-height: 1.4;
  }
}

.date-input:invalid {
  border-color: #ef4444;
}

.training-input:invalid,
.venue-input:invalid {
  border-color: #ef4444;
}

#error-notification,
#success-notification {
  transition: transform 0.3s ease-in-out;
}
</style>
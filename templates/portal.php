<?php
if ( ! defined( 'ABSPATH' ) ) exit;
$user = wp_get_current_user();
$name = $user->display_name ?: 'Admin';
wp_head();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SMS Pro Portal</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?php echo SMS_PRO_URL; ?>assets/css/app.css?v=<?php echo SMS_PRO_VERSION; ?>">
</head>
<body class="sms-app-body">

<div class="sms-app-shell">

  <!-- SIDEBAR -->
  <aside class="sms-sidebar" id="smsSidebar">
    <div class="sms-sidebar-brand">
      <div class="sms-brand-icon">🎓</div>
      <div class="sms-brand-text">
        <span class="sms-brand-name">SMS Pro</span>
        <span class="sms-brand-sub">by Sikandar Hayat Baba</span>
      </div>
    </div>

    <nav class="sms-nav">
      <a href="#" class="sms-nav-item active" data-module="dashboard">
        <span class="sms-nav-icon">⊞</span><span class="sms-nav-label">Dashboard</span>
      </a>
      <a href="#" class="sms-nav-item" data-module="students">
        <span class="sms-nav-icon">👤</span><span class="sms-nav-label">Students</span>
      </a>
      <a href="#" class="sms-nav-item" data-module="staff">
        <span class="sms-nav-icon">👥</span><span class="sms-nav-label">Staff</span>
      </a>
      <a href="#" class="sms-nav-item" data-module="classes">
        <span class="sms-nav-icon">🏫</span><span class="sms-nav-label">Classes</span>
      </a>
      <a href="#" class="sms-nav-item" data-module="timetable">
        <span class="sms-nav-icon">📅</span><span class="sms-nav-label">Timetable</span>
      </a>
      <a href="#" class="sms-nav-item" data-module="attendance">
        <span class="sms-nav-icon">✅</span><span class="sms-nav-label">Attendance</span>
      </a>
      <a href="#" class="sms-nav-item" data-module="fees">
        <span class="sms-nav-icon">💰</span><span class="sms-nav-label">Fees</span>
      </a>
      <a href="#" class="sms-nav-item" data-module="exams">
        <span class="sms-nav-icon">📝</span><span class="sms-nav-label">Exams</span>
      </a>
      <a href="#" class="sms-nav-item" data-module="library">
        <span class="sms-nav-icon">📚</span><span class="sms-nav-label">Library</span>
      </a>
      <a href="#" class="sms-nav-item" data-module="expenses">
        <span class="sms-nav-icon">📊</span><span class="sms-nav-label">Expenses</span>
      </a>
      <a href="#" class="sms-nav-item" data-module="reports">
        <span class="sms-nav-icon">📈</span><span class="sms-nav-label">Reports</span>
      </a>
      <a href="#" class="sms-nav-item" data-module="settings">
        <span class="sms-nav-icon">⚙️</span><span class="sms-nav-label">Settings</span>
      </a>
    </nav>

    <div class="sms-sidebar-footer">
      <span>v<?php echo SMS_PRO_VERSION; ?></span>
    </div>
  </aside>

  <!-- MAIN AREA -->
  <div class="sms-main-area">

    <!-- TOP BAR -->
    <header class="sms-topbar">
      <div class="sms-topbar-left">
        <button class="sms-menu-toggle" id="smsMenuToggle">☰</button>
        <div class="sms-search-wrap">
          <span class="sms-search-icon">🔍</span>
          <input type="text" class="sms-search-input" placeholder="Search students, fees, classes...">
        </div>
      </div>
      <div class="sms-topbar-right">
        <button class="sms-topbar-btn" id="smsNotifBtn" title="Notifications">
          🔔 <span class="sms-badge">3</span>
        </button>
        <div class="sms-user-chip">
          <div class="sms-user-avatar"><?php echo esc_html( strtoupper( substr($name,0,1) ) ); ?></div>
          <span class="sms-user-name"><?php echo esc_html($name); ?></span>
        </div>
        <a href="<?php echo wp_logout_url( home_url() ); ?>" class="sms-logout-btn" title="Logout">⏻</a>
      </div>
    </header>

    <!-- MODULE CONTENT -->
    <main class="sms-content" id="smsContent">

      <!-- DASHBOARD MODULE -->
      <div class="sms-module active" id="module-dashboard">
        <div class="sms-page-header">
          <div>
            <h1 class="sms-page-title">Dashboard</h1>
            <p class="sms-page-sub">Welcome back, <?php echo esc_html($name); ?>! Here's your school overview.</p>
          </div>
          <button class="sms-btn sms-btn-primary" id="refreshDashboard">↻ Refresh</button>
        </div>

        <!-- STAT CARDS -->
        <div class="sms-stats-grid">
          <div class="sms-stat-card sms-stat-green">
            <div class="sms-stat-icon">👤</div>
            <div class="sms-stat-body">
              <div class="sms-stat-value" id="stat-students">—</div>
              <div class="sms-stat-label">Total Students</div>
            </div>
          </div>
          <div class="sms-stat-card sms-stat-blue">
            <div class="sms-stat-icon">👥</div>
            <div class="sms-stat-body">
              <div class="sms-stat-value" id="stat-staff">—</div>
              <div class="sms-stat-label">Active Staff</div>
            </div>
          </div>
          <div class="sms-stat-card sms-stat-amber">
            <div class="sms-stat-icon">💰</div>
            <div class="sms-stat-body">
              <div class="sms-stat-value" id="stat-fees-due">—</div>
              <div class="sms-stat-label">Fees Due (PKR)</div>
            </div>
          </div>
          <div class="sms-stat-card sms-stat-purple">
            <div class="sms-stat-icon">✅</div>
            <div class="sms-stat-body">
              <div class="sms-stat-value" id="stat-attendance">—</div>
              <div class="sms-stat-label">Present Today</div>
            </div>
          </div>
          <div class="sms-stat-card sms-stat-rose">
            <div class="sms-stat-icon">🏫</div>
            <div class="sms-stat-body">
              <div class="sms-stat-value" id="stat-classes">—</div>
              <div class="sms-stat-label">Classes</div>
            </div>
          </div>
          <div class="sms-stat-card sms-stat-teal">
            <div class="sms-stat-icon">📥</div>
            <div class="sms-stat-body">
              <div class="sms-stat-value" id="stat-fees-collected">—</div>
              <div class="sms-stat-label">Collected This Month</div>
            </div>
          </div>
        </div>

        <!-- QUICK ACTIONS -->
        <div class="sms-card">
          <h2 class="sms-card-title">Quick Actions</h2>
          <div class="sms-quick-actions">
            <button class="sms-quick-btn" data-goto="students"><span>👤</span> Add Student</button>
            <button class="sms-quick-btn" data-goto="attendance"><span>✅</span> Mark Attendance</button>
            <button class="sms-quick-btn" data-goto="fees"><span>💳</span> Generate Challan</button>
            <button class="sms-quick-btn" data-goto="exams"><span>📝</span> Add Exam</button>
            <button class="sms-quick-btn" data-goto="timetable"><span>📅</span> View Timetable</button>
            <button class="sms-quick-btn" data-goto="reports"><span>📈</span> Run Report</button>
          </div>
        </div>
      </div>

      <!-- STUDENTS MODULE -->
      <div class="sms-module" id="module-students">
        <div class="sms-page-header">
          <div><h1 class="sms-page-title">Students</h1><p class="sms-page-sub">Student Information System</p></div>
          <button class="sms-btn sms-btn-primary" id="openAddStudentModal">+ Add Student</button>
        </div>
        <div class="sms-card">
          <div class="sms-table-controls">
            <select class="sms-select" id="filterStudentClass"><option value="">All Classes</option></select>
            <button class="sms-btn sms-btn-outline" id="loadStudentsBtn">Load</button>
          </div>
          <div class="sms-table-wrap">
            <table class="sms-table" id="studentsTable">
              <thead><tr><th>Roll No</th><th>Name</th><th>Class</th><th>Guardian</th><th>Phone</th><th>Status</th><th>Actions</th></tr></thead>
              <tbody id="studentsBody"><tr><td colspan="7" class="sms-empty">Click Load to fetch students.</td></tr></tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- TIMETABLE MODULE -->
      <div class="sms-module" id="module-timetable">
        <div class="sms-page-header">
          <div>
            <h1 class="sms-page-title">Academic Intelligence</h1>
            <p class="sms-page-sub">High-end Academic Intelligence Module · Sikandar Hayat Baba | Modern Timetable & Data Insights</p>
          </div>
          <button class="sms-btn sms-btn-primary" id="viewAnalyticsBtn">📊 View Analytics</button>
        </div>
        <div class="sms-card">
          <div class="sms-timetable-header">
            <h2 class="sms-card-title">Premium Timetable</h2>
            <div class="sms-timetable-filters">
              <div class="sms-filter-group">
                <label>Grade Level</label>
                <select class="sms-select" id="ttClassFilter"><option value="">Select Class</option></select>
              </div>
              <div class="sms-filter-group">
                <label>Term</label>
                <select class="sms-select" id="ttTermFilter">
                  <option value="">All</option>
                  <option>Term 1</option><option>Term 2</option><option>Term 3</option>
                </select>
              </div>
              <button class="sms-btn sms-btn-primary" id="loadTimetableBtn">Load</button>
            </div>
          </div>
          <div class="sms-timetable-grid-wrap">
            <div class="sms-timetable-grid" id="timetableGrid">
              <div class="sms-tt-corner"></div>
              <div class="sms-tt-day">Monday</div>
              <div class="sms-tt-day">Tuesday</div>
              <div class="sms-tt-day">Wednesday</div>
              <div class="sms-tt-day">Thursday</div>
              <div class="sms-tt-day">Friday</div>
              <!-- Rows injected by JS -->
            </div>
          </div>
        </div>
      </div>

      <!-- ATTENDANCE MODULE -->
      <div class="sms-module" id="module-attendance">
        <div class="sms-page-header">
          <div><h1 class="sms-page-title">Attendance</h1><p class="sms-page-sub">Daily attendance tracking</p></div>
          <button class="sms-btn sms-btn-primary" id="saveAttendanceBtn">💾 Save Attendance</button>
        </div>
        <div class="sms-card">
          <div class="sms-table-controls">
            <select class="sms-select" id="attClassFilter"><option value="">Select Class</option></select>
            <input type="date" class="sms-input" id="attDate" value="<?php echo date('Y-m-d'); ?>">
            <button class="sms-btn sms-btn-outline" id="loadAttendanceBtn">Load Students</button>
          </div>
          <div class="sms-table-wrap">
            <table class="sms-table" id="attendanceTable">
              <thead><tr><th>Roll No</th><th>Name</th><th>Present</th><th>Absent</th><th>Late</th><th>Leave</th></tr></thead>
              <tbody id="attendanceBody"><tr><td colspan="6" class="sms-empty">Select a class and load students.</td></tr></tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- FEES MODULE -->
      <div class="sms-module" id="module-fees">
        <div class="sms-page-header">
          <div><h1 class="sms-page-title">Financial Suite</h1><p class="sms-page-sub">Fee management & challan generation</p></div>
          <button class="sms-btn sms-btn-primary" id="openFeeModal">+ Generate Challan</button>
        </div>
        <div class="sms-card">
          <div class="sms-table-wrap">
            <table class="sms-table" id="feesTable">
              <thead><tr><th>Challan No</th><th>Student</th><th>Type</th><th>Amount</th><th>Discount</th><th>Due Date</th><th>Status</th><th>Actions</th></tr></thead>
              <tbody id="feesBody"><tr><td colspan="8" class="sms-empty">Loading fees...</td></tr></tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- EXAMS MODULE -->
      <div class="sms-module" id="module-exams">
        <div class="sms-page-header">
          <div><h1 class="sms-page-title">Examination & Gradebook</h1><p class="sms-page-sub">Custom grading scales, exam scheduling & result cards</p></div>
          <button class="sms-btn sms-btn-primary" id="openExamModal">+ Schedule Exam</button>
        </div>
        <div class="sms-card">
          <p class="sms-empty">Exams module ready. Add your first exam to get started.</p>
        </div>
      </div>

      <!-- LIBRARY MODULE -->
      <div class="sms-module" id="module-library">
        <div class="sms-page-header">
          <div><h1 class="sms-page-title">Library</h1><p class="sms-page-sub">Book tracking & issue management</p></div>
        </div>
        <div class="sms-card">
          <div class="sms-table-wrap">
            <table class="sms-table" id="libraryTable">
              <thead><tr><th>Title</th><th>Author</th><th>Category</th><th>Qty</th><th>Available</th><th>Actions</th></tr></thead>
              <tbody id="libraryBody"><tr><td colspan="6" class="sms-empty">Loading books...</td></tr></tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- EXPENSES MODULE -->
      <div class="sms-module" id="module-expenses">
        <div class="sms-page-header">
          <div><h1 class="sms-page-title">Expenses</h1><p class="sms-page-sub">School expense tracking</p></div>
          <button class="sms-btn sms-btn-primary" id="openExpenseModal">+ Add Expense</button>
        </div>
        <div class="sms-card">
          <div class="sms-table-wrap">
            <table class="sms-table" id="expensesTable">
              <thead><tr><th>Date</th><th>Category</th><th>Description</th><th>Amount</th></tr></thead>
              <tbody id="expensesBody"><tr><td colspan="4" class="sms-empty">Loading expenses...</td></tr></tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- REPORTS MODULE -->
      <div class="sms-module" id="module-reports">
        <div class="sms-page-header">
          <div><h1 class="sms-page-title">Reports & Analytics</h1></div>
        </div>
        <div class="sms-stats-grid">
          <div class="sms-card" style="grid-column: span 2;">
            <h2 class="sms-card-title">Monthly Fee Collection</h2>
            <button class="sms-btn sms-btn-outline" onclick="SMS.loadReport('monthly_fees')">Load</button>
            <div id="reportFees" class="sms-report-area"></div>
          </div>
          <div class="sms-card" style="grid-column: span 2;">
            <h2 class="sms-card-title">Attendance Summary (Last 30 Days)</h2>
            <button class="sms-btn sms-btn-outline" onclick="SMS.loadReport('attendance_summary')">Load</button>
            <div id="reportAttendance" class="sms-report-area"></div>
          </div>
        </div>
      </div>

      <!-- STAFF MODULE -->
      <div class="sms-module" id="module-staff">
        <div class="sms-page-header">
          <div><h1 class="sms-page-title">Staff</h1><p class="sms-page-sub">Staff & payroll management</p></div>
          <button class="sms-btn sms-btn-primary" id="openAddStaffModal">+ Add Staff</button>
        </div>
        <div class="sms-card">
          <div class="sms-table-wrap">
            <table class="sms-table" id="staffTable">
              <thead><tr><th>Code</th><th>Name</th><th>Role</th><th>Phone</th><th>Salary</th><th>Status</th></tr></thead>
              <tbody id="staffBody"><tr><td colspan="6" class="sms-empty">Loading staff...</td></tr></tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- CLASSES MODULE -->
      <div class="sms-module" id="module-classes">
        <div class="sms-page-header">
          <div><h1 class="sms-page-title">Classes</h1></div>
          <button class="sms-btn sms-btn-primary" id="openAddClassModal">+ Add Class</button>
        </div>
        <div class="sms-card">
          <div class="sms-table-wrap">
            <table class="sms-table" id="classesTable">
              <thead><tr><th>Class Name</th><th>Section</th><th>Capacity</th><th>Actions</th></tr></thead>
              <tbody id="classesBody"><tr><td colspan="4" class="sms-empty">Loading classes...</td></tr></tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- SETTINGS MODULE -->
      <div class="sms-module" id="module-settings">
        <div class="sms-page-header">
          <div><h1 class="sms-page-title">Settings</h1></div>
        </div>
        <div class="sms-card">
          <h2 class="sms-card-title">School Profile</h2>
          <div class="sms-form-grid">
            <div class="sms-form-group"><label>School Name</label><input type="text" class="sms-input" placeholder="SMS Pro Academy"></div>
            <div class="sms-form-group"><label>Phone</label><input type="text" class="sms-input" placeholder="+92-xxx-xxxxxxx"></div>
            <div class="sms-form-group"><label>Email</label><input type="email" class="sms-input" placeholder="admin@school.edu"></div>
            <div class="sms-form-group"><label>Address</label><input type="text" class="sms-input" placeholder="School address"></div>
          </div>
          <button class="sms-btn sms-btn-primary">Save Settings</button>
        </div>
      </div>

    </main>

    <!-- FOOTER -->
    <footer class="sms-footer">
      Designed and Developed by <strong>Sikandar Hayat Baba</strong> &nbsp;|&nbsp; SMS Pro - Ultimate School Management SaaS &nbsp;|&nbsp; Version <?php echo SMS_PRO_VERSION; ?>
    </footer>
  </div>
</div>

<!-- MODAL: Add Student -->
<div class="sms-modal-overlay" id="addStudentModal">
  <div class="sms-modal">
    <div class="sms-modal-header"><h3>Add / Edit Student</h3><button class="sms-modal-close" data-close="addStudentModal">✕</button></div>
    <div class="sms-modal-body">
      <input type="hidden" id="studentId">
      <div class="sms-form-grid">
        <div class="sms-form-group"><label>First Name *</label><input type="text" class="sms-input" id="stuFirstName" placeholder="First name"></div>
        <div class="sms-form-group"><label>Last Name *</label><input type="text" class="sms-input" id="stuLastName" placeholder="Last name"></div>
        <div class="sms-form-group"><label>Date of Birth</label><input type="date" class="sms-input" id="stuDob"></div>
        <div class="sms-form-group"><label>Gender</label>
          <select class="sms-select" id="stuGender"><option value="male">Male</option><option value="female">Female</option><option value="other">Other</option></select>
        </div>
        <div class="sms-form-group"><label>Class</label><select class="sms-select" id="stuClass"><option value="">Select Class</option></select></div>
        <div class="sms-form-group"><label>Guardian Name</label><input type="text" class="sms-input" id="stuGuardian" placeholder="Parent/Guardian"></div>
        <div class="sms-form-group"><label>Guardian Phone</label><input type="tel" class="sms-input" id="stuPhone" placeholder="+92-xxx-xxxxxxx"></div>
        <div class="sms-form-group"><label>Guardian Email</label><input type="email" class="sms-input" id="stuEmail" placeholder="guardian@email.com"></div>
      </div>
    </div>
    <div class="sms-modal-footer">
      <button class="sms-btn sms-btn-outline" data-close="addStudentModal">Cancel</button>
      <button class="sms-btn sms-btn-primary" id="saveStudentBtn">💾 Save Student</button>
    </div>
  </div>
</div>

<!-- MODAL: Generate Fee Challan -->
<div class="sms-modal-overlay" id="feeModal">
  <div class="sms-modal">
    <div class="sms-modal-header"><h3>Generate Fee Challan</h3><button class="sms-modal-close" data-close="feeModal">✕</button></div>
    <div class="sms-modal-body">
      <div class="sms-form-grid">
        <div class="sms-form-group"><label>Student ID *</label><input type="number" class="sms-input" id="feeStudentId" placeholder="Student ID"></div>
        <div class="sms-form-group"><label>Fee Type</label>
          <select class="sms-select" id="feeType">
            <option value="monthly">Monthly</option><option value="term">Term</option>
            <option value="admission">Admission</option><option value="exam">Exam</option>
          </select>
        </div>
        <div class="sms-form-group"><label>Amount (PKR) *</label><input type="number" class="sms-input" id="feeAmount" placeholder="0.00"></div>
        <div class="sms-form-group"><label>Discount (PKR)</label><input type="number" class="sms-input" id="feeDiscount" placeholder="0.00" value="0"></div>
        <div class="sms-form-group"><label>Discount Reason</label><input type="text" class="sms-input" id="feeDiscountReason" placeholder="Scholarship / Merit"></div>
        <div class="sms-form-group"><label>Due Date *</label><input type="date" class="sms-input" id="feeDueDate"></div>
      </div>
    </div>
    <div class="sms-modal-footer">
      <button class="sms-btn sms-btn-outline" data-close="feeModal">Cancel</button>
      <button class="sms-btn sms-btn-primary" id="generateChallanBtn">🧾 Generate</button>
    </div>
  </div>
</div>

<!-- MODAL: Add Expense -->
<div class="sms-modal-overlay" id="expenseModal">
  <div class="sms-modal">
    <div class="sms-modal-header"><h3>Add Expense</h3><button class="sms-modal-close" data-close="expenseModal">✕</button></div>
    <div class="sms-modal-body">
      <div class="sms-form-grid">
        <div class="sms-form-group"><label>Category *</label><input type="text" class="sms-input" id="expCategory" placeholder="e.g. Utilities"></div>
        <div class="sms-form-group"><label>Amount *</label><input type="number" class="sms-input" id="expAmount" placeholder="0.00"></div>
        <div class="sms-form-group"><label>Date</label><input type="date" class="sms-input" id="expDate" value="<?php echo date('Y-m-d'); ?>"></div>
        <div class="sms-form-group" style="grid-column:span 2;"><label>Description</label><textarea class="sms-input" id="expDesc" rows="2" placeholder="Details..."></textarea></div>
      </div>
    </div>
    <div class="sms-modal-footer">
      <button class="sms-btn sms-btn-outline" data-close="expenseModal">Cancel</button>
      <button class="sms-btn sms-btn-primary" id="saveExpenseBtn">💾 Save</button>
    </div>
  </div>
</div>

<script src="<?php echo SMS_PRO_URL; ?>assets/js/app.js?v=<?php echo SMS_PRO_VERSION; ?>"></script>
<?php wp_footer(); ?>
</body>
</html>

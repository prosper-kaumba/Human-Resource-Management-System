document.addEventListener("DOMContentLoaded", () => {
  const registerForm = document.getElementById("registerForm");
  const loginForm = document.getElementById("loginForm");

  if (registerForm) {
    registerForm.addEventListener("submit", function (e) {
      e.preventDefault();

      const username = document.getElementById("username").value;
      const email = document.getElementById("email").value;
      const password = document.getElementById("password").value;

      // Store data in localStorage (for mock purposes)
      localStorage.setItem("userEmail", email);
      localStorage.setItem("userPassword", password);

      
      window.location.href = "login.php";
    });
  }

  // Login Form Logic
  if (loginForm) {
    loginForm.addEventListener("submit", function (e) {
      e.preventDefault();

      const email = document.getElementById("loginEmail").value;
      const password = document.getElementById("loginPassword").value;

      const storedEmail = localStorage.getItem("userEmail");
      const storedPassword = localStorage.getItem("userPassword");

      if (email === storedEmail && password === storedPassword) {
        alert("Login successful!");
        window.location.href = "dashboard.php";
      } else {
        alert("Invalid email or password!");
      }
    });
  }
});


// ==========================
// FORM VALIDATION FUNCTIONS
// ==========================
function validateLoginForm() {
  const user = document.querySelector('input[name="username"]').value.trim();
  const pass = document.querySelector('input[name="password"]').value.trim();
  if (!user || !pass) {
    alert("Please fill in all fields.");
    return false;
  }
  return true;
}

function validateLeaveForm() {
  const start = new Date(document.querySelector('#start_date').value);
  const end = new Date(document.querySelector('#end_date').value);
  if (start > end) {
    alert("Start date must be before end date.");
    return false;
  }
  return true;
}

function validateRecruitmentForm() {
  const cvLink = document.getElementById("cv_link").value;
  if (!cvLink.startsWith("http")) {
    alert("Please provide a valid CV link (e.g., Google Drive).");
    return false;
  }
  return true;
}

// ==========================
// EMPLOYEE MANAGEMENT
// ==========================
function confirmDeleteEmployee(name) {
  return confirm(`Are you sure you want to delete employee "${name}"?`);
}

function filterEmployees() {
  const input = document.getElementById("search").value.toLowerCase();
  document.querySelectorAll(".employee-row").forEach(row => {
    row.style.display = row.textContent.toLowerCase().includes(input) ? "" : "none";
  });
}

// ==========================
// PAYROLL
// ==========================
function calculateNetPay() {
  const base = parseFloat(document.getElementById('baseSalary').value || 0);
  const bonus = parseFloat(document.getElementById('bonus').value || 0);
  const tax = parseFloat(document.getElementById('tax').value || 0);
  const net = base + bonus - tax;
  document.getElementById('netSalary').value = net.toFixed(2);
}

// ==========================
// ATTENDANCE
// ==========================
function confirmAttendanceMarking() {
  return confirm("Do you want to mark your attendance for today?");
}

// ==========================
// REPORTS
// ==========================
function downloadSection(id) {
  const section = document.getElementById(id);
  const blob = new Blob([section.innerHTML], { type: 'text/html' });
  const a = document.createElement('a');
  a.href = URL.createObjectURL(blob);
  a.download = 'report.php';
  a.click();
}
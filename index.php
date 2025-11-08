<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
require_once 'db.php';

function getJsonBody() {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    return is_array($data) ? $data : [];
}

if (isset($_GET['api'])) {
    header('Content-Type: application/json; charset=utf-8');
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        $res = $conn->query("SELECT * FROM students ORDER BY id DESC");
        $rows = [];
        while ($r = $res->fetch_assoc()) $rows[] = $r;
        echo json_encode(['status'=>'success','data'=>$rows]);
        exit;
    }

    if ($method === 'POST') {
        // create - supports form-data
        $student_id = trim($_POST['student_id'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $gender = $_POST['gender'] ?? 'Male';
        $department = trim($_POST['department'] ?? '');
        $dob = $_POST['dob'] ?? null;
        $address = trim($_POST['address'] ?? '');
        $semester = trim($_POST['semester'] ?? '');

        if (!$student_id || !$name || !$email) {
            echo json_encode(['status'=>'error','message'=>'Student ID, Name and Email are required']);
            exit;
        }

        $stmt = $conn->prepare("INSERT INTO students (student_id,name,email,phone,gender,department,dob,address,semester) VALUES (?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param('sssssssss', $student_id, $name, $email, $phone, $gender, $department, $dob, $address, $semester);
        $ok = $stmt->execute();
        if ($ok) echo json_encode(['status'=>'success','id'=>$stmt->insert_id]);
        else echo json_encode(['status'=>'error','message'=>$stmt->error]);
        exit;
    }

    if ($method === 'PUT') {
        $json = getJsonBody();
        $id = isset($json['id']) ? (int)$json['id'] : 0;
        if ($id <= 0) { echo json_encode(['status'=>'error','message'=>'id required']); exit; }
        $student_id = trim($json['student_id'] ?? '');
        $name = trim($json['name'] ?? '');
        $email = trim($json['email'] ?? '');
        $phone = trim($json['phone'] ?? '');
        $gender = $json['gender'] ?? 'Male';
        $department = trim($json['department'] ?? '');
        $dob = $json['dob'] ?? null;
        $address = trim($json['address'] ?? '');
        $semester = trim($json['semester'] ?? '');

        if (!$student_id || !$name || !$email) { echo json_encode(['status'=>'error','message'=>'Student ID, Name and Email required']); exit; }

        $stmt = $conn->prepare("UPDATE students SET student_id=?, name=?, email=?, phone=?, gender=?, department=?, dob=?, address=?, semester=? WHERE id=?");
        $stmt->bind_param('sssssssssi', $student_id, $name, $email, $phone, $gender, $department, $dob, $address, $semester, $id);
        $ok = $stmt->execute();
        if ($ok) echo json_encode(['status'=>'success']); else echo json_encode(['status'=>'error','message'=>$stmt->error]);
        exit;
    }

    if ($method === 'DELETE') {
        $json = getJsonBody();
        $id = isset($json['id']) ? (int)$json['id'] : 0;
        if ($id <= 0) { echo json_encode(['status'=>'error','message'=>'id required']); exit; }
        $stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
        $stmt->bind_param('i', $id);
        $ok = $stmt->execute();
        if ($ok) echo json_encode(['status'=>'success']); else echo json_encode(['status'=>'error','message'=>$stmt->error]);
        exit;
    }

    echo json_encode(['status'=>'error','message'=>'Unsupported method']);
    exit;
}

?>

<!doctype html>
<html lang="en">
<head>
    <style>
/* Body and container */
body {
  background-color: #111827; /* dark background */
  color: #e5e7eb; /* light text */
  font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
  min-height: 100vh;
  padding: 20px;
}

div.max-w-5xl {
  background-color: #1f2937; /* card background */
  padding: 20px;
  border-radius: 12px;
  box-shadow: 0 8px 20px rgba(0,0,0,0.5);
}

/* Headings */
h1, h2 {
  color: #f9fafb; /* brighter headings */
}

/* Form inputs and selects */
input, select, textarea {
  background-color: #374151;
  border: 1px solid #6b7280;
  color: #f3f4f6;
  padding: 10px;
  border-radius: 8px;
  width: 100%;
  transition: border-color 0.2s, box-shadow 0.2s;
}

input:focus, select:focus, textarea:focus {
  border-color: #8b5cf6; /* vibrant violet on focus */
  box-shadow: 0 0 6px #8b5cf6;
  outline: none;
}

/* Buttons */
button {
  padding: 8px 16px;
  border-radius: 8px;
  border: none;
  cursor: pointer;
  font-weight: 500;
  transition: all 0.2s;
}

button#submitBtn {
  background: linear-gradient(to right, #8b5cf6, #10b981);
  color: #fff;
}

button#submitBtn:hover {
  opacity: 0.9;
}

button#cancelBtn {
  background-color: #6b7280;
  color: #fff;
}

button#cancelBtn:hover {
  background-color: #4b5563;
}

/* Table */
table {
  width: 100%;
  border-collapse: collapse;
  margin-top: 16px;
}

th, td {
  border: 1px solid #6b7280;
  padding: 8px;
  text-align: left;
}

th {
  background-color: #374151;
  color: #f9fafb;
}

tr:nth-child(even) {
  background-color: #4b5563;
}

tr:nth-child(odd) {
  background-color: #374151;
}

tr:hover {
  background-color: #8b5cf6;
  color: #fff;
}

/* Message box */
#message {
  font-weight: 500;
}

/* Responsive improvements */
@media (max-width: 768px) {
  table, thead, tbody, th, td, tr {
    display: block;
  }
  
  th {
    display: none;
  }
  
  td {
    display: flex;
    justify-content: space-between;
    padding: 8px;
    border-bottom: 1px solid #6b7280;
  }
  
  td::before {
    content: attr(data-label);
    font-weight: 600;
  }
}
</style>

  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Student Registration - CRUD (Ajax)</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen p-6">
  <div class="max-w-5xl mx-auto bg-white p-6 rounded-lg shadow">
    <h1 class="text-2xl font-semibold mb-4 text-center">Student Registration</h1>

    <form id="studentForm" class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
      <input type="hidden" id="id" value="">
      <div>
        <label class="block text-sm font-medium">Student ID *</label>
        <input id="student_id" name="student_id" class="mt-1 block w-full rounded-md border-gray-300 p-2" required>
      </div>
      <div>
        <label class="block text-sm font-medium">Name *</label>
        <input id="name" name="name" class="mt-1 block w-full rounded-md border-gray-300 p-2" required>
      </div>
      <div>
        <label class="block text-sm font-medium">Email *</label>
        <input type="email" id="email" name="email" class="mt-1 block w-full rounded-md border-gray-300 p-2" required>
      </div>
      <div>
        <label class="block text-sm font-medium">Phone</label>
        <input id="phone" name="phone" class="mt-1 block w-full rounded-md border-gray-300 p-2">
      </div>
      <div>
        <label class="block text-sm font-medium">Gender</label>
        <select id="gender" name="gender" class="mt-1 block w-full rounded-md border-gray-300 p-2">
          <option>Male</option>
          <option>Female</option>
          <option>Other</option>
        </select>
      </div>
      <div>
        <label class="block text-sm font-medium">Department</label>
        <input id="department" name="department" class="mt-1 block w-full rounded-md border-gray-300 p-2">
      </div>
      <div>
        <label class="block text-sm font-medium">Date of Birth</label>
        <input type="date" id="dob" name="dob" class="mt-1 block w-full rounded-md border-gray-300 p-2">
      </div>
      <div>
        <label class="block text-sm font-medium">Semester</label>
        <input id="semester" name="semester" class="mt-1 block w-full rounded-md border-gray-300 p-2">
      </div>
      <div class="md:col-span-2">
        <label class="block text-sm font-medium">Address</label>
        <textarea id="address" name="address" rows="2" class="mt-1 block w-full rounded-md border-gray-300 p-2"></textarea>
      </div>

      <div class="md:col-span-2 flex gap-2">
        <button type="submit" id="submitBtn" class="px-4 py-2 bg-blue-600 text-white rounded">Save</button>
        <button type="button" id="cancelBtn" class="px-4 py-2 bg-gray-300 rounded hidden">Cancel</button>
      </div>
    </form>

    <hr class="my-4">

    <h2 class="text-xl font-medium mb-2">Students List</h2>
    <div id="message" class="mb-2"></div>
    <div id="studentsTable" class="overflow-auto"></div>

  </div>

<script>
const API_URL = window.location.pathname + '?api=1';

function escapeHtml(str){
  if (!str) return '';
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

async function fetchStudents(){
  const res = await fetch(API_URL);
  const json = await res.json();
  const container = document.getElementById('studentsTable');
  if (json.status !== 'success') { container.innerHTML = '<div class="text-red-500">Failed to load</div>'; return; }
  if (json.data.length === 0) { container.innerHTML = '<div class="text-gray-600">No students yet.</div>'; return; }

  let html = `<table class="min-w-full border-collapse block md:table"><thead class="block md:table-header-group"><tr class="border md:table-row">
    <th class="p-2 text-left">#</th>
    <th class="p-2 text-left">Student ID</th>
    <th class="p-2 text-left">Name</th>
    <th class="p-2 text-left">Email</th>
    <th class="p-2 text-left">Department</th>
    <th class="p-2 text-left">Semester</th>
    <th class="p-2 text-left">Actions</th>
  </tr></thead><tbody class="block md:table-row-group">`;

  json.data.forEach((s, idx) => {
    html += `<tr class="border md:table-row"><td class="p-2">${idx+1}</td>
      <td class="p-2">${escapeHtml(s.student_id)}</td>
      <td class="p-2">${escapeHtml(s.name)}</td>
      <td class="p-2">${escapeHtml(s.email)}</td>
      <td class="p-2">${escapeHtml(s.department)}</td>
      <td class="p-2">${escapeHtml(s.semester)}</td>
      <td class="p-2">
        <button class="px-2 py-1 mr-1 border rounded" onclick='startEdit(${s.id}, ${JSON.stringify(s)})'>Edit</button>
        <button class="px-2 py-1 border rounded" onclick="removeStudent(${s.id})">Delete</button>
      </td>
    </tr>`;
  });

  html += '</tbody></table>';
  container.innerHTML = html;
}

// Create or Update
document.getElementById('studentForm').addEventListener('submit', async e => {
  e.preventDefault();
  const id = document.getElementById('id').value;
  const payload = {
    student_id: document.getElementById('student_id').value.trim(),
    name: document.getElementById('name').value.trim(),
    email: document.getElementById('email').value.trim(),
    phone: document.getElementById('phone').value.trim(),
    gender: document.getElementById('gender').value,
    department: document.getElementById('department').value.trim(),
    dob: document.getElementById('dob').value,
    address: document.getElementById('address').value.trim(),
    semester: document.getElementById('semester').value.trim()
  };

  if (!payload.student_id || !payload.name || !payload.email) {
    alert('Student ID, Name and Email are required');
    return;
  }

  if (!id) {
    // Create using FormData to allow file uploads later if needed
    const formData = new FormData();
    for (const k in payload) formData.append(k, payload[k]);
    const res = await fetch(API_URL, { method: 'POST', body: formData });
    const json = await res.json();
    if (json.status === 'success') showMessage('Student added successfully'); else showMessage('Failed: '+json.message, true);
  } else {
    payload.id = parseInt(id);
    const res = await fetch(API_URL, { method: 'PUT', headers: {'Content-Type':'application/json'}, body: JSON.stringify(payload) });
    const json = await res.json();
    if (json.status === 'success') showMessage('Student updated'); else showMessage('Failed: '+json.message, true);
    document.getElementById('cancelBtn').classList.add('hidden');
    document.getElementById('submitBtn').textContent = 'Save';
  }

  document.getElementById('studentForm').reset();
  document.getElementById('id').value = '';
  fetchStudents();
});

function startEdit(id, studentObj) {
  // studentObj is passed as JSON string -> if it's an object it's okay
  const s = (typeof studentObj === 'string') ? JSON.parse(studentObj) : studentObj;
  document.getElementById('id').value = id;
  document.getElementById('student_id').value = s.student_id || '';
  document.getElementById('name').value = s.name || '';
  document.getElementById('email').value = s.email || '';
  document.getElementById('phone').value = s.phone || '';
  document.getElementById('gender').value = s.gender || 'Male';
  document.getElementById('department').value = s.department || '';
  document.getElementById('dob').value = s.dob || '';
  document.getElementById('address').value = s.address || '';
  document.getElementById('semester').value = s.semester || '';
  document.getElementById('submitBtn').textContent = 'Update';
  document.getElementById('cancelBtn').classList.remove('hidden');
}

document.getElementById('cancelBtn').addEventListener('click', () => {
  document.getElementById('studentForm').reset();
  document.getElementById('id').value = '';
  document.getElementById('cancelBtn').classList.add('hidden');
  document.getElementById('submitBtn').textContent = 'Save';
});

async function removeStudent(id) {
  if (!confirm('Delete this student?')) return;
  const res = await fetch(API_URL, { method: 'DELETE', headers: {'Content-Type':'application/json'}, body: JSON.stringify({id}) });
  const json = await res.json();
  if (json.status === 'success') showMessage('Deleted'); else showMessage('Delete failed: '+json.message, true);
  fetchStudents();
}

function showMessage(msg, isError = false) {
  const el = document.getElementById('message');
  el.textContent = msg;
  el.className = isError ? 'text-red-600 mb-2' : 'text-green-600 mb-2';
  setTimeout(() => { el.textContent = ''; }, 3500);
}

// initial load
fetchStudents();
</script>
</body>
</html>

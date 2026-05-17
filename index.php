<?php
session_start();
// db.php file-ah include pandrom. Idhu dhan $pdo connection object-ah create pannum.
include("db.php");

$loginError = "";
$uploadError = "";
$uploadSuccess = "";

// ---------- ADMIN LOGIN (SECURE FIX) ----------
if(isset($_POST['admin_login'])){
    $username = $_POST['username'];
    $password = $_POST['password'];

    // SQL Injection FIX: Prepared Statement use panni, values-ah execute-la separate-ah anuppi secure pandrom.
    $stmt = $pdo->prepare("SELECT * FROM admin WHERE `user name` = ?");
    $stmt->execute([$username]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC); // Correct PDO method: fetch()

    if($row){
        // Password check pannanum.
        if($password === $row['password']){
            $_SESSION['admin'] = $username;
            header("Location: index.php");
            exit;
        } else {
            $loginError = "Invalid Password!";
        }
    } else {
        $loginError = "Invalid Username!";
    }
}

// ---------- STUDENT LOGIN (SECURE FIX) ----------
if(isset($_POST['student_login'])){
    $reg_no = $_POST['reg_no'];

    // SQL Injection FIX
    $stmt = $pdo->prepare("SELECT * FROM student WHERE reg_no = ?");
    $stmt->execute([$reg_no]);

    if ($stmt->rowCount() > 0) { // Correct PDO method: rowCount()
        $_SESSION['reg_no'] = $reg_no;
        header("Location: index.php?loggedin=true");
        exit;
    } else {
        $loginError = "Invalid Register Number!";
    }
}

// ---------- LOGOUT (OK) ----------
if(isset($_GET['logout'])){
    session_destroy();
    header("Location: index.php");
    exit;
}

// ---------- HANDLE NOTES UPLOAD (SECURE FIX) ----------
if(isset($_POST['upload_note']) && isset($_SESSION['admin'])){
    $course = $_POST['course'];
    $semester = $_POST['semester'];
    $subject = $_POST['subject'];
    $unit = $_POST['unit'];
    $file = $_FILES['note_file'];

    $targetDir = "notes_uploads/";
    // Folder illanaa create pannum
    if(!is_dir($targetDir)) mkdir($targetDir, 0777, true);

    // File name clash aagaama irukka unique name kodukrom
    $fileName = time() . '_' . basename($file['name']);
    $targetFile = $targetDir . $fileName;

    if(move_uploaded_file($file['tmp_name'], $targetFile)){
        // SQL Injection FIX: Prepared Statement for INSERT
        $sql = "INSERT INTO notes (course, semester, subject, unit, file_path)
                 VALUES (?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);

        if($stmt->execute([$course, $semester, $subject, $unit, $targetFile])){
            $uploadSuccess = "Note uploaded successfully!";
        } else {
            $uploadError = "DB Insert Failed.";
        }
    } else {
        $uploadError = "File Upload Failed!";
    }
}
?>
<!DOCTYPE html>
<html lang="ta">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SMASC Notes Hub</title>
<style>
body{margin:0;padding:0;font-family:Arial,sans-serif;background:#f4f4f4;}
/* Header CSS UPDATED for Logo */
header{background:#003366;color:#fff;padding:15px;text-align:center; display:flex; justify-content:space-between; align-items:center;}
header h1 { margin: 0 auto; } /* H1-a center-kku kondu varum */
.logo-container { margin-left: 20px; }
.logo { height: 50px; width: auto; } /* Logo size */
.user-info { margin-right: 20px; text-align: right; }
#semester-buttons button { width: auto; margin: 5px; } /* Semester buttons-ku */

.container{padding:30px;}
input, select, button{padding:10px;margin:5px 0;width:100%;}
button{background:#ff6600;color:#fff;border:none;cursor:pointer;}
button:hover{background:#e65c00;}
.error{color:red;} .success{color:green;}
.subjects-container { display:flex; flex-wrap:wrap; justify-content:center; gap:20px; margin-top:30px; }
.subject-card { background:#fff; border-radius:12px; box-shadow:0 4px 10px rgba(0,0,0,0.1); width:180px; padding:20px; cursor:pointer; transition:transform 0.3s, box-shadow 0.3s; }
.subject-card:hover { transform:translateY(-5px); box-shadow:0 8px 15px rgba(0,0,0,0.2); }
.logout-button { margin-top:15px; padding:10px 25px; background:#ff6600; color:white; border-radius:8px; text-decoration:none; display:inline-block; }
.logout-button:hover { background:#e65c00; }
</style>
</head>
<body>
<header>
    <div class="logo-container">
        <img src="smasc_logo.png" alt="SMASC Logo" class="logo">
    </div>

    <h1>SMASC Notes Hub</h1>

    <div class="user-info">
        <?php if(isset($_SESSION['admin'])): ?>
            <p>Welcome Admin: <?php echo $_SESSION['admin']; ?> | <a href="?logout=true" style="color:white;">Logout</a></p>
        <?php elseif(isset($_SESSION['reg_no'])): ?>
            <p>Welcome Student: <?php echo $_SESSION['reg_no']; ?> | <a href="?logout=true" style="color:white;">Logout</a></p>
        <?php endif; ?>
    </div>
</header>

<div class="container">
<?php if(!isset($_SESSION['admin']) && !isset($_SESSION['reg_no'])): ?>
    <h2>Admin Login</h2>
    <form method="POST">
        <input type="text" name="username" placeholder="Username" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit" name="admin_login">Login</button>
    </form>

    <h2>Student Login</h2>
    <form method="POST">
        <input type="text" name="reg_no" placeholder="Register Number" required>
        <button type="submit" name="student_login">Login</button>
    </form>
    <?php if(!empty($loginError)) echo "<p class='error'>$loginError</p>"; ?>

<?php elseif(isset($_SESSION['admin'])): ?>
    <h2>Upload Note</h2>
    <form method="POST" enctype="multipart/form-data">
        <select name="course" required>
            <option value="">Select Course</option>
            <option value="BCA">BCA</option>
            <option value="BBA">BBA</option>
            <option value="B.Com">B.Com</option>
            <option value="B.A English">B.A English</option>
        </select>
        <input type="text" name="semester" placeholder="Semester" required>
        <input type="text" name="subject" placeholder="Subject" required>
        <input type="text" name="unit" placeholder="Unit" required>
        <input type="file" name="note_file" required>
        <button type="submit" name="upload_note">Upload</button>
    </form>
    <?php
    if(!empty($uploadError)) echo "<p class='error'>$uploadError</p>";
    if(!empty($uploadSuccess)) echo "<p class='success'>$uploadSuccess</p>";
    ?>

    <h2>Uploaded Notes</h2>
    <table border="1" cellpadding="8">
    <tr><th>ID</th><th>Course</th><th>Semester</th><th>Subject</th><th>Unit</th><th>File</th></tr>
    <?php
    $sql = "SELECT * FROM notes ORDER BY id DESC";
    // PDO correct SELECT query
    $stmt = $pdo->query($sql);

    // PDO fetch method use panni data edukrom
    while($row = $stmt->fetch(PDO::FETCH_ASSOC)){
        echo "<tr>
        <td>{$row['id']}</td>
        <td>{$row['course']}</td>
        <td>{$row['semester']}</td>
        <td>{$row['subject']}</td>
        <td>{$row['unit']}</td>
        <td><a href='{$row['file_path']}' target='_blank'>View</a></td>
        </tr>";
    }
    ?>
    </table>

<?php elseif(isset($_SESSION['reg_no'])): ?>
    <h2>Welcome <?php echo $_SESSION['reg_no']; ?> 🎓</h2>
    <p>Select your course below:</p>
    <div class="subjects-container">
        <div class="subject-card" onclick="showSemesters('BCA')"><h3>BCA</h3><p>Computer Applications</p></div>
        <div class="subject-card" onclick="showSemesters('BBA')"><h3>BBA</h3><p>Business Administration</p></div>
        <div class="subject-card" onclick="showSemesters('B.Com')"><h3>B.Com</h3><p>Commerce</p></div>
        <div class="subject-card" onclick="showSemesters('B.A English')"><h3>B.A English</h3><p>Arts in English</p></div>
    </div>
    <div id="semester-selection" style="display:none; margin-top:40px;">
        <h2 id="semester-title">Select Semester</h2>
        <div id="semester-buttons"></div>
    </div>
    <div id="subject-page" style="display:none; margin-top:40px;">
        <h2 id="subject-page-title">Subjects</h2>
        <div id="subjects-list" class="subjects-container"></div>
        <button onclick="backToSemesters()" class="logout-button">Back</button>
    </div>
    <div id="unit-selection" style="display:none; margin-top:40px;">
        <h2 id="unit-title">Select Unit</h2>
        <div id="unit-buttons" class="subjects-container"></div>
        <button onclick="backToSubjects()" class="logout-button">Back</button>
    </div>
<?php endif; ?>
</div>

<script>
const COURSE_DATA = {
    'BCA': { semesters: {
        5: [ { name: 'Data Science', units: ['bca_s5_ds_u1.html','bca_s5_ds_u2.html','bca_s5_ds_u3.html'] }, { name: 'Web Technology', units: ['bca_s5_webtech_u1','bca_s5_webtech_u2'] }, { name: 'RDBMS', units: ['bca_s5_rdbms_u1','bca_s5_rdbms_u2'] }, { name: 'Operating System', units: ['bca_s5_os_u1','bca_s5_os_u2'] } ],
        // SEMESTER 6 ADDED with example data
        6: [ { name: 'Artificial Intelligence', units: ['bca_s6_ai_u1','bca_s6_ai_u2'] } ]
    } },
    'BBA': { semesters: {
        1: [{ name:'Business Org.', units:['bba_s1_org_u1','bba_s1_org_u2'] }],
        // SEMESTER 6 ADDED with example data
        6: [ { name: 'E-Commerce', units: ['bba_s6_ecom_u1','bba_s6_ecom_u2'] } ]
    } },
    'B.Com': { semesters: {
        1: [{ name:'Financial Accounting', units:['bcom_s1_acc_u1','bcom_s1_acc_u2'] }],
        // SEMESTER 6 ADDED with example data
        6: [ { name: 'Taxation', units: ['bcom_s6_tax_u1','bcom_s6_tax_u2'] } ]
    } },
    'B.A English': { semesters: {
        1: [{ name:'Poetry', units:['baeng_s1_poetry_u1','baeng_s1_poetry_u2'] }],
        // SEMESTER 6 ADDED with example data
        6: [ { name: 'Post Colonial Studies', units: ['baeng_s6_pcs_u1','baeng_s6_pcs_u2'] } ]
    } }
};

let currentCourse = '', currentSemester = '';

function showSemesters(courseCode){
    currentCourse = courseCode;
    document.getElementById('semester-selection').style.display = 'block';
    const btns = document.getElementById('semester-buttons');
    btns.innerHTML = '';

    // Iterating for semesters 1 through 6
    for(let sem = 1; sem <= 6; sem++){
        // Check if the semester exists in the data or if it's semester 6 (to display the button)
        if(COURSE_DATA[courseCode].semesters[sem] || sem <= 5){
            const btn = document.createElement('button');
            btn.textContent = 'Semester ' + sem;
            btn.onclick = () => showSubjects(courseCode, sem);
            btn.className = 'logout-button';
            btns.appendChild(btn);
        }
    }
}

function showSubjects(courseCode, semester){
    currentSemester = semester;
    document.getElementById('semester-selection').style.display = 'none';
    const list = document.getElementById('subjects-list');
    list.innerHTML = '';

    const subjectsInSemester = COURSE_DATA[courseCode].semesters[semester];

    if (subjectsInSemester && subjectsInSemester.length > 0) {
        subjectsInSemester.forEach((subj,i)=>{
            const div=document.createElement('div');
            div.className='subject-card';
            div.innerHTML=`<h3>${subj.name}</h3><p>${subj.units.length} Units</p>`;
            div.onclick=()=>showUnits(courseCode,semester,i);
            list.appendChild(div);
        });
    } else {
        list.innerHTML = '<p>No subjects found for Semester ' + semester + ' in ' + courseCode + '. Check back later!</p>';
    }

    document.getElementById('subject-page').style.display='block';
}

function showUnits(courseCode,semester,subjectIndex){
    document.getElementById('subject-page').style.display='none';
    const unitPage=document.getElementById('unit-selection');
    unitPage.style.display='block';
    const unitBtns=document.getElementById('unit-buttons');
    unitBtns.innerHTML='';
    COURSE_DATA[courseCode].semesters[semester][subjectIndex].units.forEach((file,i)=>{
        const link=document.createElement('a');
        link.className='logout-button';
        link.href=file;
        link.textContent='Unit '+(i+1);
        unitBtns.appendChild(link);
    });
}

function backToSemesters(){ document.getElementById('subject-page').style.display='none'; document.getElementById('semester-selection').style.display='block'; }
function backToSubjects(){ document.getElementById('unit-selection').style.display='none'; document.getElementById('subject-page').style.display='block'; }
</script>
</body>
</html>
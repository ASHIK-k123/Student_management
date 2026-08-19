<?php

/* =====================================================
   DATABASE CONNECTION
===================================================== */

$host = "localhost";
$db   = "student_crud";
$user = "root";
$pass = "";

try {

    $pdo = new PDO(
        "mysql:host=$host;dbname=$db;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );

} catch (PDOException $e) {

    die("Database connection failed: " . $e->getMessage());

}


/* =====================================================
   CREATE UPLOAD FOLDER
===================================================== */

if (!is_dir("uploads")) {
    mkdir("uploads", 0777, true);
}


/* =====================================================
   DELETE STUDENT
===================================================== */

if (isset($_GET["delete"])) {

    $id = (int) $_GET["delete"];

    // Get image name
    $stmt = $pdo->prepare(
        "SELECT image FROM students WHERE id = ?"
    );

    $stmt->execute([$id]);

    $student = $stmt->fetch();

    if ($student) {

        // Delete image
        if (
            !empty($student["image"]) &&
            file_exists("uploads/" . $student["image"])
        ) {

            unlink(
                "uploads/" . $student["image"]
            );
        }


        // Delete student
        $stmt = $pdo->prepare(
            "DELETE FROM students WHERE id = ?"
        );

        $stmt->execute([$id]);
    }

    header("Location: index.php?deleted=1");
    exit;
}


/* =====================================================
   INSERT / UPDATE
===================================================== */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id = $_POST["id"] ?? "";

    $usn = trim($_POST["usn"] ?? "");

    $name = trim($_POST["name"] ?? "");

    $age = (int) ($_POST["age"] ?? 0);

    $semester = trim(
        $_POST["semester"] ?? ""
    );

    $email = trim(
        $_POST["email"] ?? ""
    );


    /* -------------------------------------------------
       VALIDATION
    ------------------------------------------------- */

    if (
        empty($usn) ||
        empty($name) ||
        empty($age) ||
        empty($semester) ||
        empty($email)
    ) {

        die("Please fill all fields.");

    }


    if (!filter_var(
        $email,
        FILTER_VALIDATE_EMAIL
    )) {

        die("Invalid email address.");

    }


    /* =================================================
       IMAGE UPLOAD
    ================================================= */

    $imageName = null;


    if (
        isset($_FILES["image"]) &&
        $_FILES["image"]["error"] === UPLOAD_ERR_OK
    ) {

        $allowedExtensions = [
            "jpg",
            "jpeg",
            "png",
            "gif",
            "webp"
        ];


        $extension = strtolower(
            pathinfo(
                $_FILES["image"]["name"],
                PATHINFO_EXTENSION
            )
        );


        if (
            !in_array(
                $extension,
                $allowedExtensions
            )
        ) {

            die(
                "Only JPG, JPEG, PNG, GIF and WEBP images are allowed."
            );

        }


        // 5 MB maximum
        if (
            $_FILES["image"]["size"] >
            5 * 1024 * 1024
        ) {

            die(
                "Image must be less than 5MB."
            );

        }


        $imageName =
            uniqid("student_", true)
            . "."
            . $extension;


        move_uploaded_file(
            $_FILES["image"]["tmp_name"],
            "uploads/" . $imageName
        );
    }


    /* =================================================
       UPDATE
    ================================================= */

    if (!empty($id)) {

        $id = (int) $id;


        // Get old image
        $stmt = $pdo->prepare(
            "SELECT image
             FROM students
             WHERE id = ?"
        );

        $stmt->execute([$id]);

        $oldStudent = $stmt->fetch();


        /* ---------------------------------------------
           UPDATE WITH NEW IMAGE
        --------------------------------------------- */

        if ($imageName) {

            // Delete old image
            if (
                $oldStudent &&
                !empty($oldStudent["image"]) &&
                file_exists(
                    "uploads/" .
                    $oldStudent["image"]
                )
            ) {

                unlink(
                    "uploads/" .
                    $oldStudent["image"]
                );
            }


            $stmt = $pdo->prepare(
                "UPDATE students
                 SET
                    usn = ?,
                    name = ?,
                    age = ?,
                    semester = ?,
                    email = ?,
                    image = ?
                 WHERE id = ?"
            );


            $stmt->execute([
                $usn,
                $name,
                $age,
                $semester,
                $email,
                $imageName,
                $id
            ]);

        }


        /* ---------------------------------------------
           UPDATE WITHOUT NEW IMAGE
        --------------------------------------------- */

        else {

            $stmt = $pdo->prepare(
                "UPDATE students
                 SET
                    usn = ?,
                    name = ?,
                    age = ?,
                    semester = ?,
                    email = ?
                 WHERE id = ?"
            );


            $stmt->execute([
                $usn,
                $name,
                $age,
                $semester,
                $email,
                $id
            ]);
        }


        header(
            "Location: index.php?updated=1"
        );

        exit;
    }


    /* =================================================
       INSERT NEW STUDENT
    ================================================= */

    $stmt = $pdo->prepare(
        "INSERT INTO students
        (
            usn,
            name,
            age,
            semester,
            email,
            image
        )
        VALUES (?, ?, ?, ?, ?, ?)"
    );


    $stmt->execute([
        $usn,
        $name,
        $age,
        $semester,
        $email,
        $imageName
    ]);


    header(
        "Location: index.php?added=1"
    );

    exit;
}


/* =====================================================
   GET EDIT STUDENT
===================================================== */

$editStudent = null;


if (isset($_GET["edit"])) {

    $id = (int) $_GET["edit"];


    $stmt = $pdo->prepare(
        "SELECT *
         FROM students
         WHERE id = ?"
    );


    $stmt->execute([$id]);

    $editStudent = $stmt->fetch();
}


/* =====================================================
   GET ALL STUDENTS
===================================================== */

$stmt = $pdo->query(
    "SELECT *
     FROM students
     ORDER BY id DESC"
);

$students = $stmt->fetchAll();

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta
name="viewport"
content="width=device-width, initial-scale=1.0"
>

<title>Student CRUD</title>


<!-- Bootstrap -->

<link
href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
rel="stylesheet"
>


<style>

/* ================================================
   PAGE
================================================ */

body {

    background: #f1f4f8;

    font-family:
        Arial,
        Helvetica,
        sans-serif;

}


/* ================================================
   MAIN CONTAINER
================================================ */

.container {

    max-width: 1200px;

}


/* ================================================
   CARDS
================================================ */

.card {

    border: none;

    border-radius: 15px;

    box-shadow:
        0 5px 25px
        rgba(0, 0, 0, 0.08);

}


/* ================================================
   TITLE
================================================ */

.main-title {

    font-weight: 700;

    color: #212529;

}


/* ================================================
   STUDENT IMAGE
================================================ */

.student-image {

    width: 60px;

    height: 60px;

    object-fit: cover;

    border-radius: 50%;

    border:
        3px solid #e9ecef;

}


/* ================================================
   TABLE
================================================ */

.table th {

    white-space: nowrap;

}


/* ================================================
   BUTTONS
================================================ */

.btn {

    border-radius: 7px;

}

</style>

</head>


<body>


<div class="container py-5">


<!-- =================================================
     TITLE
================================================= -->

<div class="text-center mb-4">

<h1 class="main-title">

Student CRUD Operation

</h1>

<p class="text-muted">

PHP + MySQL + XAMPP

</p>

</div>


<!-- =================================================
     SUCCESS MESSAGE
================================================= -->

<?php if (isset($_GET["added"])): ?>

<div class="alert alert-success">

Student inserted successfully!

</div>

<?php endif; ?>


<?php if (isset($_GET["updated"])): ?>

<div class="alert alert-success">

Student updated successfully!

</div>

<?php endif; ?>


<?php if (isset($_GET["deleted"])): ?>

<div class="alert alert-danger">

Student deleted successfully!

</div>

<?php endif; ?>


<!-- =================================================
     ADD / EDIT FORM
================================================= -->

<div class="card p-4 mb-4">


<h3 class="mb-4">

<?php

if ($editStudent) {

    echo "Edit Student";

} else {

    echo "Add Student";

}

?>

</h3>


<form
method="POST"
enctype="multipart/form-data"
>


<!-- Hidden ID -->

<input
type="hidden"
name="id"
value="<?= htmlspecialchars(
    $editStudent["id"] ?? ""
) ?>"
>


<div class="row g-3">


<!-- =================================================
     USN
================================================= -->

<div class="col-md-4">

<label class="form-label">

USN

</label>

<input
type="text"
name="usn"
class="form-control"
placeholder="Enter USN"
required
value="<?= htmlspecialchars(
    $editStudent["usn"] ?? ""
) ?>"
>

</div>


<!-- =================================================
     NAME
================================================= -->

<div class="col-md-4">

<label class="form-label">

Name

</label>

<input
type="text"
name="name"
class="form-control"
placeholder="Enter name"
required
value="<?= htmlspecialchars(
    $editStudent["name"] ?? ""
) ?>"
>

</div>


<!-- =================================================
     AGE
================================================= -->

<div class="col-md-4">

<label class="form-label">

Age

</label>

<input
type="number"
name="age"
class="form-control"
placeholder="Enter age"
min="1"
max="100"
required
value="<?= htmlspecialchars(
    $editStudent["age"] ?? ""
) ?>"
>

</div>


<!-- =================================================
     SEMESTER
================================================= -->

<div class="col-md-4">

<label class="form-label">

Semester

</label>

<select
name="semester"
class="form-select"
required
>

<option value="">
Select Semester
</option>


<?php

$semesters = [
    "1st Semester",
    "2nd Semester",
    "3rd Semester",
    "4th Semester",
    "5th Semester",
    "6th Semester",
    "7th Semester",
    "8th Semester"
];

foreach ($semesters as $semester):

?>

<option
value="<?= htmlspecialchars($semester) ?>"
<?= (
    ($editStudent["semester"] ?? "")
    === $semester
) ? "selected" : "" ?>
>

<?= htmlspecialchars($semester) ?>

</option>

<?php endforeach; ?>

</select>

</div>


<!-- =================================================
     EMAIL
================================================= -->

<div class="col-md-4">

<label class="form-label">

Email

</label>

<input
type="email"
name="email"
class="form-control"
placeholder="Enter email"
required
value="<?= htmlspecialchars(
    $editStudent["email"] ?? ""
) ?>"
>

</div>


<!-- =================================================
     IMAGE
================================================= -->

<div class="col-md-4">

<label class="form-label">

Image

</label>

<input
type="file"
name="image"
class="form-control"
accept="image/*"
>

</div>


</div>


<!-- =================================================
     BUTTONS
================================================= -->

<div class="mt-4">


<?php if ($editStudent): ?>


<button
type="submit"
class="btn btn-success"
>

Update Student

</button>


<a
href="index.php"
class="btn btn-secondary"
>

Cancel

</a>


<?php else: ?>


<button
type="submit"
class="btn btn-primary"
>

Insert Student

</button>


<?php endif; ?>


</div>


</form>

</div>


<!-- =================================================
     STUDENT TABLE
================================================= -->

<div class="card p-4">


<div
class="d-flex
       justify-content-between
       align-items-center
       mb-3"
>


<h3>

Student List

</h3>


<span class="badge bg-primary fs-6">

<?= count($students) ?>

Students

</span>


</div>


<div class="table-responsive">


<table
class="table
       table-hover
       align-middle"
>


<thead class="table-dark">


<tr>

<th>ID</th>

<th>Image</th>

<th>USN</th>

<th>Name</th>

<th>Age</th>

<th>Semester</th>

<th>Email</th>

<th>Actions</th>

</tr>


</thead>


<tbody>


<?php if (empty($students)): ?>


<tr>

<td
colspan="8"
class="text-center text-muted py-4"
>

No students found.

</td>

</tr>


<?php endif; ?>


<?php foreach ($students as $student): ?>


<tr>


<!-- ID -->

<td>

<?= $student["id"] ?>

</td>


<!-- IMAGE -->

<td>


<?php if (!empty($student["image"])): ?>


<img
src="uploads/<?= htmlspecialchars(
    $student["image"]
) ?>"
class="student-image"
>


<?php else: ?>


<span class="text-muted">

No Image

</span>


<?php endif; ?>


</td>


<!-- USN -->

<td>

<?= htmlspecialchars(
    $student["usn"]
) ?>

</td>


<!-- NAME -->

<td>

<?= htmlspecialchars(
    $student["name"]
) ?>

</td>


<!-- AGE -->

<td>

<?= htmlspecialchars(
    $student["age"]
) ?>

</td>


<!-- SEMESTER -->

<td>

<?= htmlspecialchars(
    $student["semester"]
) ?>

</td>


<!-- EMAIL -->

<td>

<?= htmlspecialchars(
    $student["email"]
) ?>

</td>


<!-- ACTIONS -->

<td>


<a
href="?edit=<?= $student["id"] ?>"
class="btn btn-sm btn-warning"
>

Edit

</a>


<a
href="?delete=<?= $student["id"] ?>"
class="btn btn-sm btn-danger"
onclick="return confirm(
'Are you sure you want to delete this student?'
)"
>

Delete

</a>


</td>


</tr>


<?php endforeach; ?>


</tbody>

</table>

</div>

</div>


</div>


</body>

</html>
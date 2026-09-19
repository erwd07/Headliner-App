<?php

session_start();

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);


/*
|--------------------------------------------------------------------------
| LOGIN CHECK
|--------------------------------------------------------------------------
*/

if (
    !isset($_SESSION['logged']) ||
    $_SESSION['logged'] !== true
) {
    header('Location: login.php');
    exit;
}


/*
|--------------------------------------------------------------------------
| DATABASE CONNECTION
|--------------------------------------------------------------------------
| EXACT CONNECTION PROVIDED BY YOU
|--------------------------------------------------------------------------
*/

$host = "localhost";
$dbname = "headliner";
$dbuser = "root";
$dbpass = "root";

try {

    $pdo = new PDO(
        "mysql:host=" . $host . ";dbname=" . $dbname . ";charset=utf8mb4",
        $dbuser,
        $dbpass,
        array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        )
    );

} catch (PDOException $e) {

    die("
        <div style='
            max-width:700px;
            margin:60px auto;
            padding:25px;
            font-family:Arial,sans-serif;
            background:#fff1f3;
            border:1px solid #e0b5bd;
            border-radius:12px;
            color:#7d2633;
        '>
            <h2>Database Connection Error</h2>
            <p>
                Unable to connect to the <strong>headliner</strong> database.
            </p>
            <p>
                Make sure MySQL is running in Laragon.
            </p>
            <small>" .
            htmlspecialchars(
                $e->getMessage(),
                ENT_QUOTES,
                'UTF-8'
            )
            . "</small>
        </div>
    ");

}


/*
|--------------------------------------------------------------------------
| HELPER
|--------------------------------------------------------------------------
*/

function e($value)
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}


/*
|--------------------------------------------------------------------------
| APPLICATION OPTIONS
|--------------------------------------------------------------------------
*/

$positions = array(
    'News Writer',
    'Photojournalist',
    'Cartoonist',
    'Layout Artist',
    'Broadcast Journalist',
    'Videojournalist',
    'Sports Writer',
    'Staff Writer'
);

$genders = array(
    'Male',
    'Female',
    'Prefer not to say'
);

$yearLevels = array(
    'First Year',
    'Second Year',
    'Third Year',
    'Fourth Year'
);


/*
|--------------------------------------------------------------------------
| FILE SETTINGS
|--------------------------------------------------------------------------
*/

$maxFileSize = 10 * 1024 * 1024;


/*
|--------------------------------------------------------------------------
| UPLOAD DIRECTORY
|--------------------------------------------------------------------------
|
| LOMPOTAPP/
|   uploads/
|       applications/
|
|--------------------------------------------------------------------------
*/

$uploadDir =
    dirname(__DIR__) .
    DIRECTORY_SEPARATOR .
    'uploads' .
    DIRECTORY_SEPARATOR .
    'applications' .
    DIRECTORY_SEPARATOR;


/*
|--------------------------------------------------------------------------
| DATABASE PATH
|--------------------------------------------------------------------------
*/

$uploadWebPath = '../uploads/applications/';


/*
|--------------------------------------------------------------------------
| FORM VARIABLES
|--------------------------------------------------------------------------
*/

$errors = array();

$success = false;


/*
|--------------------------------------------------------------------------
| STUDENT ID FROM SESSION
|--------------------------------------------------------------------------
|
| The login system/dashboard already uses:
|
| $_SESSION['student_id']
|
| so we use that first.
|--------------------------------------------------------------------------
*/

$studentId =
    isset($_SESSION['student_id'])
        ? trim((string)$_SESSION['student_id'])
        : '';


/*
|--------------------------------------------------------------------------
| FALLBACK: GET STUDENT ID FROM USER ACCOUNT
|--------------------------------------------------------------------------
|
| This is only used if student_id is not currently stored
| in the session.
|--------------------------------------------------------------------------
*/

if ($studentId === '') {

    $sessionUsername =
        isset($_SESSION['username'])
            ? trim((string)$_SESSION['username'])
            : '';

    if ($sessionUsername !== '') {

        try {

            $stmt = $pdo->prepare("
                SELECT student_id
                FROM users
                WHERE username = :username
                LIMIT 1
            ");

            $stmt->execute(
                array(
                    ':username' => $sessionUsername
                )
            );

            $user = $stmt->fetch();

            if ($user) {

                $studentId =
                    trim(
                        (string)$user['student_id']
                    );

                $_SESSION['student_id'] =
                    $studentId;
            }

        } catch (PDOException $e) {

            // Session student ID is preferred.
            // No need to stop the page here.

        }

    }

}


/*
|--------------------------------------------------------------------------
| FORM DATA
|--------------------------------------------------------------------------
*/

$form = array(

    'last_name' => '',

    'first_name' => '',

    'middle_name' => '',

    'gender' => '',

    'age' => '',

    'year_level' => '',

    'course' => '',

    'facebook' => '',

    'position' => '',

    'reason' => '',

    'background' => ''

);


/*
|--------------------------------------------------------------------------
| FORM SUBMISSION
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {


    /*
    |--------------------------------------------------------------------------
    | GET FORM VALUES
    |--------------------------------------------------------------------------
    */

    $form['last_name'] =
        trim(
            isset($_POST['last_name'])
                ? $_POST['last_name']
                : ''
        );

    $form['first_name'] =
        trim(
            isset($_POST['first_name'])
                ? $_POST['first_name']
                : ''
        );

    $form['middle_name'] =
        trim(
            isset($_POST['middle_name'])
                ? $_POST['middle_name']
                : ''
        );

    $postedStudentId =
        trim(
            isset($_POST['student_id'])
                ? $_POST['student_id']
                : ''
        );

    $form['gender'] =
        trim(
            isset($_POST['gender'])
                ? $_POST['gender']
                : ''
        );

    $form['age'] =
        trim(
            isset($_POST['age'])
                ? $_POST['age']
                : ''
        );

    $form['year_level'] =
        trim(
            isset($_POST['year_level'])
                ? $_POST['year_level']
                : ''
        );

    $form['course'] =
        trim(
            isset($_POST['course'])
                ? $_POST['course']
                : ''
        );

    $form['facebook'] =
        trim(
            isset($_POST['facebook'])
                ? $_POST['facebook']
                : ''
        );

    $form['position'] =
        trim(
            isset($_POST['position'])
                ? $_POST['position']
                : ''
        );

    $form['reason'] =
        trim(
            isset($_POST['reason'])
                ? $_POST['reason']
                : ''
        );

    $form['background'] =
        trim(
            isset($_POST['background'])
                ? $_POST['background']
                : ''
        );


    /*
    |--------------------------------------------------------------------------
    | STUDENT ID VALIDATION
    |--------------------------------------------------------------------------
    */

    if ($studentId === '') {

        $errors[] =
            'Your account does not have a registered Student ID.';

    } elseif ($postedStudentId !== $studentId) {

        $errors[] =
            'The Student ID does not match your account.';

    }


    if (
        !preg_match(
            '/^\d{7}-\d$/',
            $postedStudentId
        )
    ) {

        $errors[] =
            'Student ID must follow the format 1234567-1.';

    }


    /*
    |--------------------------------------------------------------------------
    | NAME VALIDATION
    |--------------------------------------------------------------------------
    */

    if ($form['last_name'] === '') {

        $errors[] =
            'Last name is required.';

    }

    if ($form['first_name'] === '') {

        $errors[] =
            'First name is required.';

    }


    /*
    |--------------------------------------------------------------------------
    | GENDER
    |--------------------------------------------------------------------------
    */

    if (
        !in_array(
            $form['gender'],
            $genders,
            true
        )
    ) {

        $errors[] =
            'Please select your gender.';

    }


    /*
    |--------------------------------------------------------------------------
    | AGE
    |--------------------------------------------------------------------------
    */

    $age =
        filter_var(
            $form['age'],
            FILTER_VALIDATE_INT
        );

    if (
        $age === false ||
        $age < 15 ||
        $age > 99
    ) {

        $errors[] =
            'Age must be between 15 and 99.';

    }


    /*
    |--------------------------------------------------------------------------
    | YEAR LEVEL
    |--------------------------------------------------------------------------
    */

    if (
        !in_array(
            $form['year_level'],
            $yearLevels,
            true
        )
    ) {

        $errors[] =
            'Please select your year level.';

    }


    /*
    |--------------------------------------------------------------------------
    | COURSE
    |--------------------------------------------------------------------------
    */

    if ($form['course'] === '') {

        $errors[] =
            'Academic program / course is required.';

    }


    /*
    |--------------------------------------------------------------------------
    | FACEBOOK
    |--------------------------------------------------------------------------
    */

    if (
        !filter_var(
            $form['facebook'],
            FILTER_VALIDATE_URL
        )
    ) {

        $errors[] =
            'Please provide a valid Facebook profile link.';

    }


    /*
    |--------------------------------------------------------------------------
    | POSITION
    |--------------------------------------------------------------------------
    */

    if (
        !in_array(
            $form['position'],
            $positions,
            true
        )
    ) {

        $errors[] =
            'Please select a desired position.';

    }


    /*
    |--------------------------------------------------------------------------
    | REASON
    |--------------------------------------------------------------------------
    */

    if ($form['reason'] === '') {

        $errors[] =
            'Please explain why you chose this position.';

    }


    /*
    |--------------------------------------------------------------------------
    | BACKGROUND
    |--------------------------------------------------------------------------
    */

    if (
        !in_array(
            $form['background'],
            array('Yes', 'No'),
            true
        )
    ) {

        $errors[] =
            'Please indicate whether you have a journalism background.';

    }


    /*
    |--------------------------------------------------------------------------
    | APPLICANT PHOTO
    |--------------------------------------------------------------------------
    */

    $photo =
        isset($_FILES['applicant_photo'])
            ? $_FILES['applicant_photo']
            : null;


    $photoMime = '';
    $photoExtension = '';


    if (
        !$photo ||
        $photo['error'] !== UPLOAD_ERR_OK
    ) {

        $errors[] =
            'Please upload your applicant photo.';

    } else {


        /*
        |--------------------------------------------------------------------------
        | PHOTO SIZE
        |--------------------------------------------------------------------------
        */

        if (
            $photo['size'] >
            $maxFileSize
        ) {

            $errors[] =
                'Applicant photo must not exceed 10 MB.';

        }


        /*
        |--------------------------------------------------------------------------
        | PHOTO TYPE
        |--------------------------------------------------------------------------
        */

        $imageInfo =
            @getimagesize(
                $photo['tmp_name']
            );


        if ($imageInfo === false) {

            $errors[] =
                'The applicant photo is not a valid image.';

        } else {

            $photoMime =
                isset($imageInfo['mime'])
                    ? $imageInfo['mime']
                    : '';


            $allowedPhotoTypes = array(

                'image/jpeg' => 'jpg',

                'image/png' => 'png',

                'image/webp' => 'webp'

            );


            if (
                !isset(
                    $allowedPhotoTypes[$photoMime]
                )
            ) {

                $errors[] =
                    'Photo must be JPG, PNG, or WEBP.';

            } else {

                $photoExtension =
                    $allowedPhotoTypes[$photoMime];

            }

        }

    }


    /*
    |--------------------------------------------------------------------------
    | SAMPLE OUTPUT
    |--------------------------------------------------------------------------
    */

    $sample =
        isset($_FILES['sample_output'])
            ? $_FILES['sample_output']
            : null;


    if (
        !$sample ||
        $sample['error'] !== UPLOAD_ERR_OK
    ) {

        $errors[] =
            'Please upload your sample output.';

    } else {


        /*
        |--------------------------------------------------------------------------
        | PDF SIZE
        |--------------------------------------------------------------------------
        */

        if (
            $sample['size'] >
            $maxFileSize
        ) {

            $errors[] =
                'Sample output must not exceed 10 MB.';

        }


        /*
        |--------------------------------------------------------------------------
        | PDF MIME
        |--------------------------------------------------------------------------
        */

        $finfo =
            new finfo(
                FILEINFO_MIME_TYPE
            );


        $sampleMime =
            $finfo->file(
                $sample['tmp_name']
            );


        $sampleExtension =
            strtolower(
                pathinfo(
                    $sample['name'],
                    PATHINFO_EXTENSION
                )
            );


        if (
            $sampleMime !== 'application/pdf' ||
            $sampleExtension !== 'pdf'
        ) {

            $errors[] =
                'Sample output must be a PDF file.';

        }

    }


    /*
    |--------------------------------------------------------------------------
    | DATABASE CHECKS
    |--------------------------------------------------------------------------
    */

    if (empty($errors)) {

        try {


            /*
            |--------------------------------------------------------------------------
            | CHECK USER
            |--------------------------------------------------------------------------
            */

            $checkUser =
                $pdo->prepare("
                    SELECT student_id
                    FROM users
                    WHERE student_id = :student_id
                    LIMIT 1
                ");


            $checkUser->execute(
                array(
                    ':student_id' =>
                        $postedStudentId
                )
            );


            if (!$checkUser->fetch()) {

                $errors[] =
                    'This Student ID is not registered in the system.';

            }


            /*
            |--------------------------------------------------------------------------
            | CHECK DUPLICATE APPLICATION
            |--------------------------------------------------------------------------
            */

            if (empty($errors)) {

                $duplicate =
                    $pdo->prepare("
                        SELECT id
                        FROM applications
                        WHERE student_id = :student_id
                        LIMIT 1
                    ");


                $duplicate->execute(
                    array(
                        ':student_id' =>
                            $postedStudentId
                    )
                );


                if ($duplicate->fetch()) {

                    $errors[] =
                        'You have already submitted an application.';

                }

            }

        } catch (PDOException $e) {

            $errors[] =
                'Unable to check your application record: ' .
                $e->getMessage();

        }

    }


    /*
    |--------------------------------------------------------------------------
    | CREATE UPLOAD DIRECTORY
    |--------------------------------------------------------------------------
    */

    if (empty($errors)) {

        if (!is_dir($uploadDir)) {

            if (
                !mkdir(
                    $uploadDir,
                    0755,
                    true
                ) &&
                !is_dir($uploadDir)
            ) {

                $errors[] =
                    'Unable to create the application upload folder.';

            }

        }


        if (
            empty($errors) &&
            !is_writable($uploadDir)
        ) {

            $errors[] =
                'The application upload folder is not writable.';

        }

    }


    /*
    |--------------------------------------------------------------------------
    | SAVE FILES
    |--------------------------------------------------------------------------
    */

    $savedFiles = array();


    if (empty($errors)) {

        $safeStudentId =
            preg_replace(
                '/[^A-Za-z0-9_-]/',
                '_',
                $postedStudentId
            );


        /*
        |--------------------------------------------------------------------------
        | UNIQUE FILE NAMES
        |--------------------------------------------------------------------------
        */

        $photoName =
            $safeStudentId .
            '_photo_' .
            bin2hex(
                random_bytes(8)
            ) .
            '.' .
            $photoExtension;


        $sampleName =
            $safeStudentId .
            '_sample_' .
            bin2hex(
                random_bytes(8)
            ) .
            '.pdf';


        /*
        |--------------------------------------------------------------------------
        | FILE PATHS
        |--------------------------------------------------------------------------
        */

        $photoPath =
            $uploadDir .
            $photoName;


        $samplePath =
            $uploadDir .
            $sampleName;


        /*
        |--------------------------------------------------------------------------
        | DATABASE FILE PATHS
        |--------------------------------------------------------------------------
        */

        $photoDatabasePath =
            $uploadWebPath .
            $photoName;


        $sampleDatabasePath =
            $uploadWebPath .
            $sampleName;


        /*
        |--------------------------------------------------------------------------
        | MOVE PHOTO
        |--------------------------------------------------------------------------
        */

        if (
            !move_uploaded_file(
                $photo['tmp_name'],
                $photoPath
            )
        ) {

            $errors[] =
                'Unable to save the applicant photo.';

        } else {

            $savedFiles[] =
                $photoPath;

        }


        /*
        |--------------------------------------------------------------------------
        | MOVE PDF
        |--------------------------------------------------------------------------
        */

        if (empty($errors)) {

            if (
                !move_uploaded_file(
                    $sample['tmp_name'],
                    $samplePath
                )
            ) {

                @unlink($photoPath);

                $errors[] =
                    'Unable to save the sample output.';

            } else {

                $savedFiles[] =
                    $samplePath;

            }

        }


        /*
        |--------------------------------------------------------------------------
        | SAVE APPLICATION TO DATABASE
        |--------------------------------------------------------------------------
        */

        if (empty($errors)) {

            try {

                $pdo->beginTransaction();


                $stmt =
                    $pdo->prepare("
                        INSERT INTO applications
                        (
                            student_id,
                            last_name,
                            first_name,
                            middle_name,
                            gender,
                            age,
                            year_level,
                            course,
                            facebook_url,
                            desired_position,
                            motivation,
                            journalism_background,
                            applicant_photo_path,
                            sample_output_path,
                            status,
                            submitted_at
                        )
                        VALUES
                        (
                            :student_id,
                            :last_name,
                            :first_name,
                            :middle_name,
                            :gender,
                            :age,
                            :year_level,
                            :course,
                            :facebook,
                            :position,
                            :reason,
                            :background,
                            :applicant_photo,
                            :sample_output,
                            :status,
                            NOW()
                        )
                    ");


                $stmt->execute(
                    array(

                        ':student_id' =>
                            $postedStudentId,

                        ':last_name' =>
                            $form['last_name'],

                        ':first_name' =>
                            $form['first_name'],

                        ':middle_name' =>
                            $form['middle_name'] !== ''
                                ? $form['middle_name']
                                : null,

                        ':gender' =>
                            $form['gender'],

                        ':age' =>
                            $age,

                        ':year_level' =>
                            $form['year_level'],

                        ':course' =>
                            $form['course'],

                        ':facebook' =>
                            $form['facebook'],

                        ':position' =>
                            $form['position'],

                        ':reason' =>
                            $form['reason'],

                        ':background' =>
                            $form['background'],

                        ':applicant_photo' =>
                            $photoDatabasePath,

                        ':sample_output' =>
                            $sampleDatabasePath,

                        ':status' =>
                            'Pending'

                    )
                );


                $pdo->commit();


                $success = true;


            } catch (Throwable $e) {


                if (
                    $pdo->inTransaction()
                ) {

                    $pdo->rollBack();

                }


                /*
                |--------------------------------------------------------------------------
                | DELETE FILES IF DATABASE INSERT FAILS
                |--------------------------------------------------------------------------
                */

                foreach (
                    $savedFiles
                    as $savedFile
                ) {

                    if (
                        is_file($savedFile)
                    ) {

                        @unlink(
                            $savedFile
                        );

                    }

                }


                $errors[] =
                    'Unable to save your application: ' .
                    $e->getMessage();

            }

        }

    }

}

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>
    Application Form | The Campus Headliner
</title>


<style>

/* =========================================================
   FONTS
========================================================= */

@import url(
    'https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap'
);


/* =========================================================
   VARIABLES
========================================================= */

:root {

    --navy: #171b4d;

    --navy-dark: #0f1238;

    --navy-light: #222966;

    --blue: #4355a7;

    --paper: #f7f8fe;

    --white: #ffffff;

    --ink: #202759;

    --muted: #697291;

    --border: #d7dced;

    --soft: #eef0f9;

    --gold: #f4c75c;

    --danger: #a83d4b;

    --danger-bg: #fff0f2;

    --success: #28734b;

    --success-bg: #edf8f1;
}


/* =========================================================
   RESET
========================================================= */

* {
    box-sizing: border-box;
}


html {
    scroll-behavior: smooth;
}


body {

    margin: 0;

    background:
        var(--paper);

    color:
        var(--ink);

    font-family:
        'DM Sans',
        Arial,
        sans-serif;
}


a {

    color: inherit;

    text-decoration: none;
}


button,
input,
select,
textarea {

    font-family: inherit;
}


/* =========================================================
   SIDEBAR
   MATCHES DASHBOARD
========================================================= */

.sidebar {

    position: fixed;

    top: 0;

    left: 0;

    bottom: 0;

    width: 250px;

    background:
        linear-gradient(
            160deg,
            #11163f 0%,
            #1b2257 52%,
            #252e70 100%
        );

    color: white;

    z-index: 100;

    overflow: hidden;

    transition:
        width .28s ease;
}


/* =========================================================
   LOGO AREA
   SAME AS DASHBOARD
========================================================= */

.logo-area {

    padding:
        25px 22px 20px;

    border-bottom:
        1px solid
        rgba(255,255,255,.09);

    transition:
        padding .28s ease;
}


.logo-area img {

    width: 118px;

    height: 118px;

    display: block;

    object-fit: contain;
}


.portal-label {

    margin-top: 10px;

    color:
        #aeb8df;

    font-size: 9px;

    font-weight: 700;

    letter-spacing: .15em;

    text-transform: uppercase;
}


/* =========================================================
   NAV
========================================================= */

.nav {

    padding:
        18px 12px;
}


.nav-title {

    margin:
        0 12px 9px;

    color:
        #aab5e4;

    font-size: 9px;

    font-weight: 700;

    letter-spacing: .15em;

    text-transform: uppercase;
}


.nav a {

    position: relative;

    display: flex;

    align-items: center;

    gap: 11px;

    padding:
        12px;

    margin:
        3px 0;

    border-radius:
        9px;

    color:
        #d7dcf4;

    font-size: 13px;

    font-weight: 600;

    transition:
        background .2s ease,
        color .2s ease;
}


.nav a:hover { background: transparent; color: #ffffff; }


.nav a.active { background: transparent; color: #ffffff; box-shadow: none; }


.nav a.active::after { display: none; }


/* =========================================================
   ICONS
========================================================= */

.nav svg {

    width: 18px;

    height: 18px;

    flex-shrink: 0;

    fill: none;

    stroke: currentColor;

    stroke-width: 1.8;

    stroke-linecap: round;

    stroke-linejoin: round;
}


/* =========================================================
   MAIN
========================================================= */

.main {

    width:
        calc(100% - 250px);

    margin-left:
        250px;

    min-height: 100vh;

    transition:
        width .28s ease,
        margin-left .28s ease;
}


/* =========================================================
   TOPBAR
========================================================= */

.topbar {

    height: 76px;

    background:
        #ffffff;

    border-bottom:
        1px solid
        var(--border);

    display: flex;

    align-items: center;

    padding:
        0 36px;

    position: sticky;

    top: 0;

    z-index: 10;
}


.topbar-left {

    display: flex;

    align-items: center;

    gap: 14px;
}


.topbar-text {

    color:
        var(--muted);

    font-size: 10px;

    font-weight: 700;

    letter-spacing: .11em;

    text-transform: uppercase;
}


/* =========================================================
   MENU BUTTON
   CLEAN DASHBOARD VERSION
========================================================= */

.menu-toggle {

    width: 38px;

    height: 38px;

    display: grid;

    place-items: center;

    border:
        1px solid
        var(--border);

    border-radius:
        10px;

    background:
        #ffffff;

    color:
        var(--navy);

    cursor:
        pointer;

    transition:
        .2s ease;
}


.menu-toggle:hover {

    border-color:
        #c8cce1;

    background:
        var(--soft);

    transform:
        translateY(-1px);
}


.menu-toggle svg {

    width: 19px;

    height: 19px;

    fill: none;

    stroke: currentColor;

    stroke-width: 2;

    stroke-linecap: round;
}


/* =========================================================
   PAGE
========================================================= */

.page {

    width:
        100%;

    max-width:
        1500px;

    margin:
        0 auto;

    padding:
        45px
        clamp(22px,4vw,65px)
        70px;

    display:
        grid;

    grid-template-columns:
        minmax(260px,.75fr)
        minmax(560px,1.5fr);

    gap:
        45px;
}


/* =========================================================
   INTRO
========================================================= */

.intro {

    padding-top:
        7px;
}


.eyebrow {

    margin:
        0 0 12px;

    color:
        var(--blue);

    font-size:
        10px;

    font-weight:
        700;

    letter-spacing:
        .18em;

    text-transform:
        uppercase;
}


h1 {

    margin:
        0;

    font-family:
        'Playfair Display',
        Georgia,
        serif;

    font-size:
        clamp(36px,3.3vw,52px);

    line-height:
        1.04;

    letter-spacing:
        -.04em;
}


.rule {

    width:
        43px;

    height:
        3px;

    margin:
        20px 0;

    background:
        var(--navy);
}


.intro-text {

    max-width:
        450px;

    color:
        var(--muted);

    font-size:
        13px;

    line-height:
        1.75;
}


.note {

    font-size:
        11px;

    color:
        var(--muted);

    line-height:
        1.6;
}


.required {

    color:
        var(--danger);
}


/* =========================================================
   POSITIONS
========================================================= */

.positions {

    margin-top:
        30px;

    padding:
        18px;

    border:
        1px solid
        var(--border);

    background:
        var(--soft);
}


.positions h2 {

    margin:
        0 0 13px;

    font-size:
        10px;

    letter-spacing:
        .13em;

    text-transform:
        uppercase;
}


.positions ul {

    display:
        grid;

    grid-template-columns:
        1fr 1fr;

    gap:
        7px 18px;

    margin:
        0;

    padding-left:
        16px;

    color:
        #39426d;

    font-size:
        12px;

    line-height:
        1.5;
}


/* =========================================================
   ALERT
========================================================= */

.alert {

    margin-bottom:
        22px;

    padding:
        14px 16px;

    border-radius:
        10px;

    font-size:
        12px;

    line-height:
        1.6;
}


.alert.error {

    background:
        var(--danger-bg);

    border:
        1px solid
        #e4b6bd;

    color:
        #7d2633;
}


.alert ul {

    margin:
        0;

    padding-left:
        18px;
}


/* =========================================================
   SUCCESS
========================================================= */

.success-card {

    padding:
        25px;

    background:
        var(--success-bg);

    border:
        1px solid
        #b8ddc7;

    border-radius:
        12px;

    color:
        #1f5d3d;
}


.success-card h2 {

    margin:
        0 0 8px;

    font-family:
        'Playfair Display',
        Georgia,
        serif;

    font-size:
        25px;
}


.success-card p {

    margin:
        0;

    font-size:
        13px;

    line-height:
        1.65;
}


/* =========================================================
   FORM SECTIONS
========================================================= */

.section {

    border:
        0;

    margin:
        0 0 32px;

    padding:
        0;
}


.section legend {

    width:
        100%;

    display:
        flex;

    align-items:
        center;

    gap:
        12px;

    color:
        var(--ink);

    font-family:
        'Playfair Display',
        Georgia,
        serif;

    font-size:
        18px;

    font-weight:
        700;
}


.section legend::before,
.section legend::after {

    content:
        "";

    height:
        1px;

    flex:
        1;

    background:
        var(--border);
}


.section legend::before {

    flex:
        .08;
}


.number {

    color:
        var(--blue);

    font-family:
        'DM Sans',
        sans-serif;

    font-size:
        10px;

    letter-spacing:
        .14em;
}


/* =========================================================
   FORM GRID
========================================================= */

.fields {

    display:
        grid;

    grid-template-columns:
        repeat(6,1fr);

    gap:
        17px 12px;

    margin-top:
        24px;
}


.field {

    grid-column:
        span 6;
}


.third {

    grid-column:
        span 2;
}


.half {

    grid-column:
        span 3;
}


/* =========================================================
   LABELS
========================================================= */

label,
.label {

    display:
        block;

    margin-bottom:
        7px;

    color:
        #27305f;

    font-size:
        10px;

    font-weight:
        700;

    letter-spacing:
        .11em;

    text-transform:
        uppercase;
}


/* =========================================================
   INPUTS
========================================================= */

input,
select,
textarea {

    width:
        100%;

    border:
        1px solid
        #bdc7e1;

    border-radius:
        9px;

    outline:
        none;

    background:
        #ffffff;

    color:
        var(--ink);

    font-size:
        13px;
}


input,
select {

    height:
        44px;

    padding:
        0 12px;
}


textarea {

    min-height:
        125px;

    padding:
        12px;

    resize:
        vertical;
}


input:focus,
select:focus,
textarea:focus {

    border-color:
        var(--blue);

    box-shadow:
        0 0 0 3px
        rgba(67,85,167,.13);
}


input[readonly] {

    background:
        #f0f2f8;

    color:
        #596384;

    cursor:
        not-allowed;
}


.help {

    display:
        block;

    margin-top:
        5px;

    color:
        var(--muted);

    font-size:
        10px;

    line-height:
        1.5;
}


/* =========================================================
   RADIO
========================================================= */

.radios {

    display:
        flex;

    flex-wrap:
        wrap;

    align-items:
        center;

    gap:
        10px 19px;

    min-height:
        44px;
}


.radios label {

    display:
        flex;

    align-items:
        center;

    gap:
        7px;

    margin:
        0;

    color:
        #3c456e;

    font-size:
        12px;

    font-weight:
        500;

    letter-spacing:
        0;

    text-transform:
        none;

    cursor:
        pointer;
}


.radios input[type="radio"] {

    width:
        15px;

    height:
        15px;

    margin:
        0;

    accent-color:
        var(--navy);
}


.choices {

    display:
        grid;

    grid-template-columns:
        1fr 1fr;

    gap:
        11px 25px;
}


.choice {

    display:
        flex;

    align-items:
        center;

    gap:
        7px;

    color:
        #3c456e;

    font-size:
        12px;

    cursor:
        pointer;
}


.choice input {

    width:
        15px;

    height:
        15px;

    accent-color:
        var(--navy);
}


/* =========================================================
   APPLICANT PHOTO
   CLEANER SHAPE
========================================================= */

.photo-card {

    display:
        grid;

    grid-template-columns:
        145px
        1fr;

    align-items:
        center;

    gap:
        22px;

    padding:
        20px;

    border:
        1px solid
        var(--border);

    border-radius:
        14px;

    background:
        #ffffff;

    box-shadow:
        0 5px 18px
        rgba(25,35,85,.04);
}


/* =========================================================
   PHOTO PREVIEW
========================================================= */

.photo-preview-wrap {

    width:
        145px;

    height:
        145px;

    display:
        grid;

    place-items:
        center;

    overflow:
        hidden;

    border-radius:
        13px;

    background:
        var(--soft);

    border:
        1px solid
        var(--border);
}


.photo-preview {

    display:
        none;

    width:
        100%;

    height:
        100%;

    object-fit:
        cover;
}


.photo-preview.visible {

    display:
        block;
}


.photo-placeholder {

    display:
        flex;

    flex-direction:
        column;

    align-items:
        center;

    justify-content:
        center;

    padding:
        15px;

    color:
        #7c88b2;

    text-align:
        center;
}


.photo-placeholder svg {

    width:
        42px;

    height:
        42px;

    margin-bottom:
        7px;
}


.photo-placeholder span {

    font-size:
        9px;

    font-weight:
        700;

    letter-spacing:
        .08em;

    text-transform:
        uppercase;
}


/* =========================================================
   PHOTO INFO
========================================================= */

.photo-info h3 {

    margin:
        0 0 7px;

    color:
        var(--ink);

    font-size:
        16px;
}


.photo-info p {

    margin:
        0 0 13px;

    color:
        var(--muted);

    font-size:
        11px;

    line-height:
        1.65;
}


/* =========================================================
   PHOTO BUTTON
========================================================= */

.photo-button {

    position:
        relative;

    display:
        inline-flex;

    align-items:
        center;

    gap:
        7px;

    padding:
        10px 14px;

    border:
        1px solid
        var(--border);

    border-radius:
        8px;

    background:
        var(--soft);

    color:
        var(--navy);

    font-size:
        11px;

    font-weight:
        700;

    cursor:
        pointer;
}


.photo-button:hover {

    border-color:
        var(--blue);

    background:
        #e6eafa;
}


.photo-button svg {

    width:
        15px;

    height:
        15px;
}


.photo-button input {

    position:
        absolute;

    inset:
        0;

    width:
        100%;

    height:
        100%;

    opacity:
        0;

    cursor:
        pointer;
}


.file-name {

    display:
        block;

    margin-top:
        8px;

    color:
        var(--muted);

    font-size:
        10px;

    word-break:
        break-word;
}


/* =========================================================
   PDF UPLOAD
========================================================= */

.upload {

    position:
        relative;

    min-height:
        130px;

    display:
        grid;

    place-items:
        center;

    border:
        1.5px dashed
        #adb8da;

    border-radius:
        12px;

    background:
        rgba(237,240,250,.55);

    text-align:
        center;

    cursor:
        pointer;
}


.upload:hover {

    border-color:
        var(--blue);

    background:
        var(--soft);
}


.upload input {

    position:
        absolute;

    inset:
        0;

    width:
        100%;

    height:
        100%;

    opacity:
        0;

    cursor:
        pointer;
}


.upload svg {

    width:
        28px;

    height:
        28px;

    color:
        #8290c2;
}


.upload span {

    display:
        block;

    margin-top:
        7px;

    color:
        #313b70;

    font-size:
        12px;
}


.upload small {

    display:
        block;

    margin-top:
        3px;

    color:
        var(--muted);

    font-size:
        10px;
}


/* =========================================================
   SUBMIT
========================================================= */

.submit-row {

    padding-top:
        8px;

    border-top:
        1px solid
        var(--border);
}


button[type="submit"] {

    margin-top:
        14px;

    padding:
        13px 23px;

    border:
        0;

    border-radius:
        8px;

    background:
        var(--navy);

    color:
        #ffffff;

    font-size:
        11px;

    font-weight:
        700;

    letter-spacing:
        .08em;

    text-transform:
        uppercase;

    cursor:
        pointer;

    transition:
        background .2s ease,
        transform .2s ease;
}


button[type="submit"]:hover {

    background:
        var(--blue);

    transform:
        translateY(-1px);
}


button[type="submit"]:disabled {

    opacity:
        .6;

    cursor:
        not-allowed;

    transform:
        none;
}


.submit-note {

    margin:
        9px 0 0;

    color:
        var(--muted);

    font-size:
        10px;

    line-height:
        1.5;
}


/* =========================================================
   COLLAPSED SIDEBAR
   SAME DIMENSIONS AS DASHBOARD
========================================================= */

body.sidebar-collapsed .sidebar {

    width:
        82px;
}


body.sidebar-collapsed .main {

    width:
        calc(100% - 82px);

    margin-left:
        82px;
}


body.sidebar-collapsed .logo-area {

    padding:
        18px 12px;

    display:
        grid;

    place-items:
        center;
}


body.sidebar-collapsed .logo-area img {

    width:
        54px;

    height:
        54px;
}


body.sidebar-collapsed .portal-label,
body.sidebar-collapsed .nav-title,
body.sidebar-collapsed .nav a span {

    display:
        none;
}


body.sidebar-collapsed .nav {

    padding:
        22px 12px;
}


body.sidebar-collapsed .nav a {

    justify-content:
        center;

    padding:
        13px 8px;
}


body.sidebar-collapsed .nav a.active::after { display: none; }


/* =========================================================
   TABLET
========================================================= */

@media (max-width: 1100px) {

    .page {

        grid-template-columns:
            1fr;

        gap:
            30px;
    }


    .intro {

        max-width:
            700px;
    }


    .positions {

        max-width:
            650px;
    }

}


/* =========================================================
   MOBILE
========================================================= */

@media (max-width: 720px) {

    .sidebar {

        position:
            relative;

        width:
            100%;

        height:
            auto;

        overflow:
            visible;
    }


    body.sidebar-collapsed .sidebar {

        width:
            100%;
    }


    .logo-area {

        display:
            flex;

        align-items:
            center;

        gap:
            14px;

        padding:
            14px 18px;
    }


    .logo-area img {

        width:
            70px;

        height:
            70px;
    }


    .portal-label {

        margin:
            0;
    }


    .nav {

        display:
            flex;

        overflow-x:
            auto;

        gap:
            4px;

        padding:
            9px 12px;
    }


    .nav-title {

        display:
            none;
    }


    .nav a {

        flex:
            0 0 auto;

        padding:
            9px 10px;

        font-size:
            11px;
    }


    body.sidebar-collapsed .nav {

        padding:
            9px 12px;
    }


    body.sidebar-collapsed .nav a {

        justify-content:
            flex-start;

        padding:
            9px 10px;

        font-size:
            11px;
    }


    body.sidebar-collapsed .nav a span {

        display:
            inline;
    }


    body.sidebar-collapsed .logo-area {

        display:
            flex;

        padding:
            14px 18px;
    }


    body.sidebar-collapsed .logo-area img {

        width:
            70px;

        height:
            70px;
    }


    body.sidebar-collapsed .portal-label {

        display:
            block;
    }


    body.sidebar-collapsed .main {

        width:
            100%;

        margin-left:
            0;
    }


    .main {

        width:
            100%;

        margin-left:
            0;
    }


    .topbar {

        height:
            62px;

        padding:
            0 18px;
    }


    .topbar-text {

        display:
            none;
    }


    .page {

        grid-template-columns:
            1fr;

        padding:
            32px 18px 55px;

        gap:
            30px;
    }


    .third,
    .half {

        grid-column:
            span 6;
    }


    .choices {

        grid-template-columns:
            1fr;
    }


    .photo-card {

        grid-template-columns:
            1fr;

        text-align:
            center;
    }


    .photo-preview-wrap {

        margin:
            0 auto;
    }


    .positions ul {

        grid-template-columns:
            1fr;
    }

}


/* =========================================================
   SMALL MOBILE
========================================================= */

@media (max-width: 480px) {

    h1 {

        font-size:
            36px;
    }


    .photo-card {

        padding:
            15px;
    }


    .photo-preview-wrap {

        width:
            125px;

        height:
            125px;
    }

}

</style>

    <link rel="stylesheet" href="../css/sidebar-icons.css">
</head>


<body>


<!-- =======================================================
     SIDEBAR
======================================================== -->

<aside class="sidebar">


    <!--
    IMPORTANT:
    This is now the SAME logo used by dashboard.php.
    dashboard.php uses ../assets/ch-mark.png.
    -->

    <div class="logo-area">

        <img
            src="../assets/ch-mark.png"
            alt="The Campus Headliner"
        >

        <div class="portal-label">
            Applicant Portal
        </div>

    </div>


    <nav class="nav">


        <div class="nav-title">
            Menu
        </div>


        <!-- =================================================
             DASHBOARD
        ================================================== -->

        <a href="dashboard.php">

            <svg viewBox="0 0 24 24">

                <path
                    d="m3 10 9-7 9 7v11H3z"
                />

                <path
                    d="M9 21v-7h6v7"
                />

            </svg>

            <span>
                Dashboard
            </span>

        </a>


        <!-- =================================================
             APPLICATION FORM
        ================================================== -->

        <a
            href="application.php"
            class="active"
        >

            <svg viewBox="0 0 24 24">

                <rect
                    x="4"
                    y="3"
                    width="16"
                    height="18"
                    rx="2"
                />

                <path
                    d="M8 8h8"
                />

                <path
                    d="M8 12h8"
                />

                <path
                    d="M8 16h5"
                />

            </svg>

            <span>
                Application Form
            </span>

        </a>


        <!-- =================================================
             TRACK APPLICATION
        ================================================== -->

        <a href="tracker.php">

            <svg viewBox="0 0 24 24">

                <circle
                    cx="12"
                    cy="12"
                    r="9"
                />

                <path
                    d="M12 7v5l3 2"
                />

            </svg>

            <span>
                Track My Application
            </span>

        </a>


        <!-- =================================================
             ABOUT US
        ================================================== -->

        <a href="about.php">

            <svg viewBox="0 0 24 24">

                <circle
                    cx="12"
                    cy="12"
                    r="9"
                />

                <path
                    d="M12 11v6"
                />

                <path
                    d="M12 7h.01"
                />

            </svg>

            <span>
                About Us
            </span>

        </a>


        <!-- =================================================
             OFFICIAL SLSU WEBSITE
        ================================================== -->

        <a
            href="https://www.southernleytestateu.edu.ph/index.php/en/"
            target="_blank"
            rel="noopener noreferrer"
        >

            <svg viewBox="0 0 24 24">

                <path
                    d="M14 5h5v5"
                />

                <path
                    d="m13 11 6-6"
                />

                <path
                    d="M19 13v5a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h5"
                />

            </svg>

            <span>
                Official SLSU Site
            </span>

        </a>


    </nav>

</aside>


<!-- =======================================================
     MAIN
======================================================== -->

<main class="main">


    <!-- ===================================================
         TOP BAR
    ==================================================== -->

    <header class="topbar">


        <div class="topbar-left">


            <button
                type="button"
                class="menu-toggle"
                id="sidebarToggle"
                aria-label="Toggle sidebar"
            >

                <svg viewBox="0 0 24 24">

                    <path
                        d="M4 7h16"
                    />

                    <path
                        d="M4 12h16"
                    />

                    <path
                        d="M4 17h16"
                    />

                </svg>

            </button>


            <span class="topbar-text">

                Recruitment · Academic Year 2026–2027

            </span>


        </div>


    </header>


    <!-- ===================================================
         PAGE
    ==================================================== -->

    <div class="page">


        <!-- =================================================
             LEFT INTRODUCTION
        ================================================== -->

        <section
            class="intro"
            id="about"
        >


            <p class="eyebrow">
                Now recruiting
            </p>


            <h1>
                Join The Campus Headliner
            </h1>


            <div class="rule"></div>


            <p class="intro-text">

                Students who are interested in becoming
                part of our publication are welcome to submit
                their application through this official online
                application form.

                We are looking for passionate, driven
                individuals ready to contribute to campus
                journalism.

            </p>


            <p class="note">

                All fields marked with
                <span class="required">*</span>
                are required.

            </p>


            <!-- OPEN POSITIONS -->

            <aside class="positions">


                <h2>
                    Open Positions
                </h2>


                <ul>

                    <?php foreach (
                        $positions
                        as $position
                    ): ?>

                        <li>
                            <?= e($position) ?>
                        </li>

                    <?php endforeach; ?>

                </ul>


            </aside>


        </section>


        <!-- =================================================
             RIGHT FORM
        ================================================== -->

        <section>


            <!-- SUCCESS -->

            <?php if ($success): ?>


                <div class="success-card">


                    <h2>
                        Application submitted successfully.
                    </h2>


                    <p>

                        Your application and uploaded files
                        have been saved successfully.

                        Your application status is currently
                        <strong>Pending</strong>.

                        You can check your application through
                        <strong>Track My Application</strong>
                        in the sidebar.

                    </p>


                </div>


            <?php else: ?>


                <!-- ERRORS -->

                <?php if (!empty($errors)): ?>


                    <div
                        class="alert error"
                        role="alert"
                    >

                        <ul>

                            <?php foreach (
                                $errors
                                as $error
                            ): ?>

                                <li>
                                    <?= e($error) ?>
                                </li>

                            <?php endforeach; ?>

                        </ul>

                    </div>


                <?php endif; ?>


                <!-- =================================================
                     APPLICATION FORM
                ================================================== -->

                <form
                    action=""
                    method="POST"
                    enctype="multipart/form-data"
                    id="applicationForm"
                >


                    <!-- =============================================
                         SECTION 01
                    ============================================== -->

                    <fieldset class="section">


                        <legend>

                            <span class="number">
                                01
                            </span>

                            Personal Information

                        </legend>


                        <div class="fields">


                            <!-- LAST NAME -->

                            <div class="field third">


                                <label for="last_name">

                                    Last Name
                                    <span class="required">*</span>

                                </label>


                                <input
                                    type="text"
                                    id="last_name"
                                    name="last_name"
                                    value="<?= e($form['last_name']) ?>"
                                    autocomplete="family-name"
                                    required
                                >


                            </div>


                            <!-- FIRST NAME -->

                            <div class="field third">


                                <label for="first_name">

                                    First Name
                                    <span class="required">*</span>

                                </label>


                                <input
                                    type="text"
                                    id="first_name"
                                    name="first_name"
                                    value="<?= e($form['first_name']) ?>"
                                    autocomplete="given-name"
                                    required
                                >


                            </div>


                            <!-- MIDDLE NAME -->

                            <div class="field third">


                                <label for="middle_name">

                                    Middle Name

                                </label>


                                <input
                                    type="text"
                                    id="middle_name"
                                    name="middle_name"
                                    value="<?= e($form['middle_name']) ?>"
                                >


                            </div>


                            <!-- STUDENT ID -->

                            <div class="field">


                                <label for="student_id">

                                    Student ID Number
                                    <span class="required">*</span>

                                </label>


                                <input
                                    type="text"
                                    id="student_id"
                                    name="student_id"
                                    value="<?= e($studentId) ?>"
                                    placeholder="e.g. 2210012-1"
                                    maxlength="9"
                                    readonly
                                    required
                                >


                                <small class="help">

                                    Your Student ID is connected
                                    to your registered account.

                                </small>


                            </div>


                            <!-- =====================================
                                 APPLICANT PHOTO
                                 DIRECTLY AFTER STUDENT ID
                            ====================================== -->

                            <div class="field">


                                <span class="label">

                                    Applicant Photo
                                    <span class="required">*</span>

                                </span>


                                <div class="photo-card">


                                    <!-- PHOTO PREVIEW -->

                                    <div class="photo-preview-wrap">


                                        <img
                                            id="photoPreview"
                                            class="photo-preview"
                                            alt="Applicant photo preview"
                                        >


                                        <div
                                            class="photo-placeholder"
                                            id="photoPlaceholder"
                                        >

                                            <svg viewBox="0 0 24 24">

                                                <circle
                                                    cx="12"
                                                    cy="8"
                                                    r="4"
                                                />

                                                <path
                                                    d="M4 21c.7-4 3.3-6 8-6s7.3 2 8 6"
                                                />

                                            </svg>


                                            <span>
                                                Photo Preview
                                            </span>

                                        </div>


                                    </div>


                                    <!-- PHOTO INFORMATION -->

                                    <div class="photo-info">


                                        <h3>
                                            Upload your applicant photo
                                        </h3>


                                        <p>

                                            Please upload a recent,
                                            clear headshot with your
                                            face visible.

                                            Accepted formats:
                                            JPG, PNG, or WEBP.

                                            Maximum file size:
                                            <strong>10 MB</strong>.

                                        </p>


                                        <label
                                            class="photo-button"
                                            for="applicant_photo"
                                        >


                                            <svg viewBox="0 0 24 24">

                                                <path
                                                    d="M12 16V4"
                                                />

                                                <path
                                                    d="m8 8 4-4 4 4"
                                                />

                                                <path
                                                    d="M5 15v4h14v-4"
                                                />

                                            </svg>


                                            Choose Photo


                                            <input
                                                type="file"
                                                id="applicant_photo"
                                                name="applicant_photo"
                                                accept="image/jpeg,image/png,image/webp"
                                                required
                                            >


                                        </label>


                                        <span
                                            class="file-name"
                                            id="photoFileName"
                                        >
                                            No photo selected
                                        </span>


                                    </div>


                                </div>


                            </div>


                            <!-- GENDER -->

                            <div class="field">


                                <span class="label">

                                    Gender
                                    <span class="required">*</span>

                                </span>


                                <div class="radios">


                                    <?php foreach (
                                        $genders
                                        as $gender
                                    ): ?>


                                        <label>


                                            <input
                                                type="radio"
                                                name="gender"
                                                value="<?= e($gender) ?>"
                                                <?= $form['gender'] === $gender
                                                    ? 'checked'
                                                    : '' ?>
                                                required
                                            >


                                            <?= e($gender) ?>


                                        </label>


                                    <?php endforeach; ?>


                                </div>


                            </div>


                            <!-- AGE -->

                            <div class="field half">


                                <label for="age">

                                    Age
                                    <span class="required">*</span>

                                </label>


                                <input
                                    type="number"
                                    id="age"
                                    name="age"
                                    min="15"
                                    max="99"
                                    value="<?= e($form['age']) ?>"
                                    placeholder="e.g. 19"
                                    required
                                >


                            </div>


                            <!-- YEAR LEVEL -->

                            <div class="field half">


                                <label for="year_level">

                                    Year Level
                                    <span class="required">*</span>

                                </label>


                                <select
                                    id="year_level"
                                    name="year_level"
                                    required
                                >


                                    <option
                                        value=""
                                        disabled
                                        <?= $form['year_level'] === ''
                                            ? 'selected'
                                            : '' ?>
                                    >
                                        Select year level
                                    </option>


                                    <?php foreach (
                                        $yearLevels
                                        as $year
                                    ): ?>


                                        <option
                                            value="<?= e($year) ?>"
                                            <?= $form['year_level'] === $year
                                                ? 'selected'
                                                : '' ?>
                                        >

                                            <?= e($year) ?>

                                        </option>


                                    <?php endforeach; ?>


                                </select>


                            </div>


                            <!-- COURSE -->

                            <div class="field">


                                <label for="course">

                                    Academic Program / Course
                                    <span class="required">*</span>

                                </label>


                                <input
                                    type="text"
                                    id="course"
                                    name="course"
                                    value="<?= e($form['course']) ?>"
                                    placeholder="e.g. Bachelor of Arts in Communication"
                                    required
                                >


                            </div>


                            <!-- FACEBOOK -->

                            <div class="field">


                                <label for="facebook">

                                    Active Facebook Profile Link
                                    <span class="required">*</span>

                                </label>


                                <input
                                    type="url"
                                    id="facebook"
                                    name="facebook"
                                    value="<?= e($form['facebook']) ?>"
                                    placeholder="https://www.facebook.com/yourprofile"
                                    required
                                >


                                <small class="help">

                                    Enter the URL of your active
                                    Facebook profile.

                                </small>


                            </div>


                        </div>


                    </fieldset>


                    <!-- =============================================
                         SECTION 02
                    ============================================== -->

                    <fieldset class="section">


                        <legend>

                            <span class="number">
                                02
                            </span>

                            Application Information

                        </legend>


                        <div class="fields">


                            <!-- DESIRED POSITION -->

                            <div class="field">


                                <span class="label">

                                    Desired Position
                                    <span class="required">*</span>

                                </span>


                                <div class="choices">


                                    <?php foreach (
                                        $positions
                                        as $position
                                    ): ?>


                                        <label class="choice">


                                            <input
                                                type="radio"
                                                name="position"
                                                value="<?= e($position) ?>"
                                                <?= $form['position'] === $position
                                                    ? 'checked'
                                                    : '' ?>
                                                required
                                            >


                                            <span>
                                                <?= e($position) ?>
                                            </span>


                                        </label>


                                    <?php endforeach; ?>


                                </div>


                            </div>


                            <!-- REASON -->

                            <div class="field">


                                <label for="reason">

                                    Why did you choose this position?
                                    <span class="required">*</span>

                                </label>


                                <textarea
                                    id="reason"
                                    name="reason"
                                    placeholder="Tell us why you are interested in this position and what makes you suitable for the role."
                                    required
                                ><?= e($form['reason']) ?></textarea>


                            </div>


                            <!-- JOURNALISM BACKGROUND -->

                            <div class="field">


                                <span class="label">

                                    Do you have a background
                                    in journalism?
                                    <span class="required">*</span>

                                </span>


                                <div class="radios">


                                    <label>


                                        <input
                                            type="radio"
                                            name="background"
                                            value="Yes"
                                            <?= $form['background'] === 'Yes'
                                                ? 'checked'
                                                : '' ?>
                                            required
                                        >


                                        Yes


                                    </label>


                                    <label>


                                        <input
                                            type="radio"
                                            name="background"
                                            value="No"
                                            <?= $form['background'] === 'No'
                                                ? 'checked'
                                                : '' ?>
                                            required
                                        >


                                        No


                                    </label>


                                </div>


                            </div>


                            <!-- SAMPLE OUTPUT -->

                            <div class="field">


                                <label for="sample_output">

                                    Submission of Sample Output
                                    <span class="required">*</span>

                                </label>


                                <small class="help">

                                    PDF only · Maximum size:
                                    <strong>10 MB</strong>

                                </small>


                                <label
                                    class="upload"
                                    for="sample_output"
                                >


                                    <input
                                        type="file"
                                        id="sample_output"
                                        name="sample_output"
                                        accept="application/pdf,.pdf"
                                        required
                                    >


                                    <div>


                                        <svg viewBox="0 0 24 24">

                                            <path
                                                d="M12 16V4"
                                            />

                                            <path
                                                d="m8 8 4-4 4 4"
                                            />

                                            <path
                                                d="M5 15v4h14v-4"
                                            />

                                        </svg>


                                        <span
                                            id="sampleFileName"
                                        >

                                            Click to browse
                                            or drag and drop

                                        </span>


                                        <small>

                                            PDF only · 10 MB maximum

                                        </small>


                                    </div>


                                </label>


                            </div>


                            <!-- SUBMIT -->

                            <div class="field submit-row">


                                <button
                                    type="submit"
                                    id="submitButton"
                                >

                                    Submit Application

                                </button>


                                <p class="submit-note">

                                    By submitting this form,
                                    you confirm that all
                                    information provided is
                                    accurate and complete.

                                </p>


                            </div>


                        </div>


                    </fieldset>


                </form>


            <?php endif; ?>


        </section>


    </div>


</main>


<script>

/*
|--------------------------------------------------------------------------
| SIDEBAR TOGGLE
|--------------------------------------------------------------------------
*/

const sidebarToggle =
    document.getElementById(
        'sidebarToggle'
    );


if (sidebarToggle) {

    sidebarToggle.addEventListener(
        'click',
        function () {

            document.body.classList.toggle(
                'sidebar-collapsed'
            );


            localStorage.setItem(
                'headlinerSidebarCollapsed',
                document.body.classList.contains(
                    'sidebar-collapsed'
                )
            );

        }
    );

}


/*
|--------------------------------------------------------------------------
| RESTORE SIDEBAR STATE
|--------------------------------------------------------------------------
*/

if (
    window.innerWidth > 720 &&
    localStorage.getItem(
        'headlinerSidebarCollapsed'
    ) === 'true'
) {

    document.body.classList.add(
        'sidebar-collapsed'
    );

}


/*
|--------------------------------------------------------------------------
| FILE SIZE
|--------------------------------------------------------------------------
*/

const MAX_FILE_SIZE =
    10 * 1024 * 1024;


/*
|--------------------------------------------------------------------------
| APPLICANT PHOTO
|--------------------------------------------------------------------------
*/

const photoInput =
    document.getElementById(
        'applicant_photo'
    );


const photoPreview =
    document.getElementById(
        'photoPreview'
    );


const photoPlaceholder =
    document.getElementById(
        'photoPlaceholder'
    );


const photoFileName =
    document.getElementById(
        'photoFileName'
    );


if (photoInput) {

    photoInput.addEventListener(
        'change',
        function () {

            const file =
                this.files[0];


            if (!file) {

                return;

            }


            /*
            |--------------------------------------------------------------------------
            | SIZE
            |--------------------------------------------------------------------------
            */

            if (
                file.size >
                MAX_FILE_SIZE
            ) {

                alert(
                    'Applicant photo must not exceed 10 MB.'
                );

                this.value = '';

                photoPreview.classList.remove(
                    'visible'
                );

                photoPlaceholder.style.display =
                    'flex';

                photoFileName.textContent =
                    'No photo selected';

                return;

            }


            /*
            |--------------------------------------------------------------------------
            | TYPE
            |--------------------------------------------------------------------------
            */

            const allowedTypes = [

                'image/jpeg',

                'image/png',

                'image/webp'

            ];


            if (
                !allowedTypes.includes(
                    file.type
                )
            ) {

                alert(
                    'Please choose a JPG, PNG, or WEBP image.'
                );

                this.value = '';

                return;

            }


            /*
            |--------------------------------------------------------------------------
            | FILE NAME
            |--------------------------------------------------------------------------
            */

            photoFileName.textContent =
                file.name;


            /*
            |--------------------------------------------------------------------------
            | PREVIEW
            |--------------------------------------------------------------------------
            */

            const objectUrl =
                URL.createObjectURL(
                    file
                );


            photoPreview.src =
                objectUrl;


            photoPreview.classList.add(
                'visible'
            );


            photoPlaceholder.style.display =
                'none';


            photoPreview.onload =
                function () {

                    URL.revokeObjectURL(
                        objectUrl
                    );

                };

        }
    );

}


/*
|--------------------------------------------------------------------------
| SAMPLE OUTPUT
|--------------------------------------------------------------------------
*/

const sampleInput =
    document.getElementById(
        'sample_output'
    );


const sampleFileName =
    document.getElementById(
        'sampleFileName'
    );


if (sampleInput) {

    sampleInput.addEventListener(
        'change',
        function () {

            const file =
                this.files[0];


            if (!file) {

                return;

            }


            /*
            |--------------------------------------------------------------------------
            | SIZE
            |--------------------------------------------------------------------------
            */

            if (
                file.size >
                MAX_FILE_SIZE
            ) {

                alert(
                    'Sample output must not exceed 10 MB.'
                );

                this.value = '';

                sampleFileName.textContent =
                    'Click to browse or drag and drop';

                return;

            }


            /*
            |--------------------------------------------------------------------------
            | PDF
            |--------------------------------------------------------------------------
            */

            const extension =
                file.name
                    .split('.')
                    .pop()
                    .toLowerCase();


            if (
                extension !== 'pdf'
            ) {

                alert(
                    'Please choose a PDF file.'
                );

                this.value = '';

                sampleFileName.textContent =
                    'Click to browse or drag and drop';

                return;

            }


            /*
            |--------------------------------------------------------------------------
            | DISPLAY FILE NAME
            |--------------------------------------------------------------------------
            */

            sampleFileName.textContent =
                file.name;

        }
    );

}


/*
|--------------------------------------------------------------------------
| FINAL FORM VALIDATION
|--------------------------------------------------------------------------
*/

const applicationForm =
    document.getElementById(
        'applicationForm'
    );


if (applicationForm) {

    applicationForm.addEventListener(
        'submit',
        function (event) {

            const photo =
                photoInput &&
                photoInput.files
                    ? photoInput.files[0]
                    : null;


            const sample =
                sampleInput &&
                sampleInput.files
                    ? sampleInput.files[0]
                    : null;


            /*
            |--------------------------------------------------------------------------
            | PHOTO
            |--------------------------------------------------------------------------
            */

            if (
                photo &&
                photo.size >
                MAX_FILE_SIZE
            ) {

                event.preventDefault();

                alert(
                    'Applicant photo must not exceed 10 MB.'
                );

                return;

            }


            /*
            |--------------------------------------------------------------------------
            | PDF
            |--------------------------------------------------------------------------
            */

            if (
                sample &&
                sample.size >
                MAX_FILE_SIZE
            ) {

                event.preventDefault();

                alert(
                    'Sample output must not exceed 10 MB.'
                );

                return;

            }


            /*
            |--------------------------------------------------------------------------
            | DISABLE SUBMIT
            |--------------------------------------------------------------------------
            */

            const submitButton =
                document.getElementById(
                    'submitButton'
                );


            if (submitButton) {

                submitButton.disabled =
                    true;

                submitButton.textContent =
                    'Saving Application...';

            }

        }
    );

}

</script>


</body>

</html>
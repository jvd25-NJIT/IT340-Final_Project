<?php

/* connects to the SQL database using database.php */
require_once('database.php');
/* connects to the file that sends post requests to API */
require_once('ai_helper.php');

/* looks at the received POST request action and assigns it to variable, comes up as empty string if no POST
request was sent */
$action = $_POST['action'] ?? '';




/* if the POST request (from VM1 in the home page) was labeled an upload */
if ($action === 'upload'){

    /* fills in all of the information from the POST request into a fill in the blank SQL statement, puts
    default values for some fields, converts binary of audio file into plaintext first */
    $email    = $_POST['user_email'] ?? '';
    $filename = $_POST['filename'] ?? '';
    $mimeType = $_POST['mime_type'] ?? 'audio/mpeg';
    $isPublic = (int) ($_POST['is_public'] ?? 0);
    $audioBase64 = $_POST['audio_base64'] ?? '';
    $audioBin = base64_decode($_POST['audio_base64'] ?? '');

    /* sends it to the Gemini API using ai_helper.php */
    $aiResult   = generateTranscriptAndNotes($audioBase64, $mimeType);
    $transcript = $aiResult['transcript'];
    $aiNotes    = $aiResult['ai_notes'];

    /* fills in all of the fields for the SQL statement and executes it */
    $stmt = $pdo->prepare("
        INSERT INTO user_recordings (user_email, filename, mime_type, audio_data, transcript, ai_notes, is_public)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$email, $filename, $mimeType, $audioBin, $transcript, $aiNotes, $isPublic]);

    /* notifies the fron end that JSON data is gonna be sent */
    header('Content-Type: application/json');
    /* turns PHP code into plaintext so it can be sent over the network */
    echo json_encode(['status' => 'success']);
    /* stops the program */
    exit;
}




/* if the user selected the list all option from the POST request */
if ($action === 'list_all'){

    /* gets all of the recordings in the database and shows the newest one first, will be filtered 
    specifically for the user's recordings through VM1 home.php */
    $recordings = $pdo->query("
        SELECT id, user_email, filename, transcript, ai_notes, is_public, created_at
        FROM user_recordings
        ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

    /* gets all of the comments in the database, oldest-first, will be filtered in home.php */
    $comments = $pdo->query("
        SELECT id, recording_id, author_email, comment_text, created_at
        FROM recording_comments
        ORDER BY created_at ASC")->fetchAll(PDO::FETCH_ASSOC);

    /* same thing as the last if statement: specifying that it will be sending JSON data*/
    header('Content-Type: application/json');
    /* packs data as recordings and comments list into a JSON list, to be sent to VM1 */
    echo json_encode(['recordings' => $recordings, 'comments' => $comments]);
    /* ends the program */
    exit;
}




/* if the user selected the get audio option from the POST request to retrieve the audio file
from database */
if ($action === 'get_audio'){
    /* gets the specific ID number to identify the audio file, forces it to be an integer for the query*/
    $id = (int) ($_POST['id'] ?? 0);

    /* prepares SQL query, executes it, and fetches or gets the whole row that was queried (if it exists) */
    $stmt = $pdo->prepare("SELECT mime_type, audio_data FROM user_recordings WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    /* sets http header to the exact audio file type and outputs the binary data to audio.php so it can be
    streamed, gives a 404 error code if row is not found */
    if ($row) {
        header('Content-Type: ' . $row['mime_type']);
        echo $row['audio_data'];
    } else {
        http_response_code(404);
    }
    exit;
}



/* if the user selected the add comment option from the POST request */
if ($action === 'add_comment'){

    /* gets the specific recording ID, user email of the one writing the comment, 
    and the text of the comment itself */
    $recordingId = (int) ($_POST['recording_id'] ?? 0);
    $authorEmail = $_POST['author_email'] ?? '';
    $commentText = trim($_POST['comment_text'] ?? '');

    /* if the recording actually exists and the comment is not empty, it inserts the comment into the 
    database table */
    if ($recordingId > 0 && $commentText !== '') {
        $stmt = $pdo->prepare("
            INSERT INTO recording_comments (recording_id, author_email, comment_text)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$recordingId, $authorEmail, $commentText]);
    }

    /* again specifies that the response is JSON data and sends a JSON confirmation message to VM1, 
    then ends the program */
    header('Content-Type: application/json');
    echo json_encode(['status' => 'success']);
    exit;
}



/* if the user selected the toggle public option from the POST request */
if ($action === 'toggle_public'){
    /* takes rhe recording ID, user email of the user, and the visibility status as an interger */
    $id       = (int) ($_POST['recording_id'] ?? 0);
    $email    = $_POST['user_email'] ?? '';
    $isPublic = (int) ($_POST['is_public'] ?? 0);

    /* prepares the SQL query and executes it after filling in the information */
    $stmt = $pdo->prepare("
        UPDATE user_recordings
        SET is_public = ?
        WHERE id = ? AND user_email = ?");
    $stmt->execute([$isPublic, $id, $email]);

    /* same thing as before */
    header('Content-Type: application/json');
    echo json_encode(['status' => 'success']);
    exit;
}


?>
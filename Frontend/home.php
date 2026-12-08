<?php 
/* connects user to session memory so that the website knows if the user is logged in */
session_start();

/* if the session does not have a logged in user, send him or her to login.php*/
if (!isset($_SESSION['user'])){

    header("Location: login.php");

    exit();

}

/* granted the user is logged in, take his email so that we can show them their name in dashboard */
$email_name = $_SESSION['user'];


/* creates a reusable function for sending data to the backend and converts the answer to a PHP array */
function callApi($data) {
    /* sends a post request to the api */
    $ch = curl_init('http://192.168.112.20/recordings_api.php');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($data),
        CURLOPT_RETURNTRANSFER => true,
    ]);
    $res = curl_exec($ch);
    curl_close($ch);
    
    /* converts JSON text data into a PHP array, gives empty array if the reply is empty */
    return json_decode($res ?: '', true) ?? [];
}

/* cleans up text in case of symbols, fake code, or blank inputs */
function safe($text) {
    return htmlspecialchars($text ?? '');
}

/* checks if the user clicked a button on a POST form */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    /* checks if an audio file was successfully uploaded */
    if (isset($_FILES['audio']) && $_FILES['audio']['error'] === UPLOAD_ERR_OK) {
        /* retrieves info from the input form and sends it to VM2's recordings api */
        callApi([
            'action'       => 'upload',
            'user_email'   => $email_name,
            'filename'     => basename($_FILES['audio']['name']),
            'mime_type'    => $_FILES['audio']['type'] ?: 'audio/mpeg',
            'is_public'    => isset($_POST['is_public']) ? 1 : 0,
            'audio_base64' => base64_encode(file_get_contents($_FILES['audio']['tmp_name']))
        ]);
    } 
    /* if the user submits a comment, sends that info to recodings api */
    elseif (isset($_POST['comment_text'], $_POST['recording_id'])) {
        callApi([
            'action'       => 'add_comment',
            'recording_id' => $_POST['recording_id'],
            'author_email' => $email_name,
            'comment_text' => $_POST['comment_text']
        ]);
    } 
    /* if the user changes the visibility public setting, also sends that info to recording api*/
    elseif (isset($_POST['toggle_public'], $_POST['recording_id'])) {
        callApi([
            'action'       => 'toggle_public',
            'recording_id' => $_POST['recording_id'],
            'user_email'   => $email_name,
            'is_public'    => (int) $_POST['new_status']
        ]);
    }

    /* refreshes the home page immediately so the browser's refresh button doesn't run the same action twice */
    header("Location: home.php");
    exit();
}

/* stores all of the information from user_recordings and recording_comments table into a variable */
$data = callApi(['action' => 'list_all']);

/* empty list to group comments to where they belong */
$commentsByRec = [];
/* loops through each comment and has an empty list if there are none yet*/
foreach ($data['comments'] ?? [] as $c) {
    /* groups comments based on their recording ID */
    $commentsByRec[$c['recording_id']][] = $c;
}

/* empty list for user's recordings and the recordings of others */
$myRecordings    = [];
$otherRecordings = [];

/* loops through every recording */
foreach ($data['recordings'] ?? [] as $r) {
    /* creates a personal list for user's recordings */
    if ($r['user_email'] === $email_name) {
        $myRecordings[] = $r;
    } 
    /* public lists for users that publish their recordings */
    elseif ((int) $r['is_public'] === 1) {
        $otherRecordings[] = $r;
    }
}

/* formats how recordings will be shown by taking three inputs: recording data, comments, and whether the
recording belongs to the user*/
function showRecording($rec, $comments, $isMine) { ?>
    <div>
        <p>
            <strong><?= safe($rec['filename']) ?></strong>
            <?= $isMine ? '(' . safe($rec['created_at']) . ')' : '— by ' . safe($rec['user_email']) ?>
        </p>

        <!-- makes a button for visibility option of the recording, sends post request when toggled -->
        <?php if ($isMine): ?>
            <form method="POST">
                <strong>Status:</strong> <?= $rec['is_public'] ? 'Public' : 'Private' ?>
                <input type="hidden" name="recording_id" value="<?= (int) $rec['id'] ?>">
                <input type="hidden" name="new_status" value="<?= $rec['is_public'] ? 0 : 1 ?>">
                <button type="submit" name="toggle_public" value="1">
                    <?= $rec['is_public'] ? 'Make Private' : 'Publish (Make Public)' ?>
                </button>
            </form>
        <?php endif; ?>

        <!-- uses audio.php to get the audio stream of the file, so it can played in the browser -->
        <audio controls src="audio.php?id=<?= (int) $rec['id'] ?>"></audio>

        <!-- checks if transcript and/or AI notes exist, prints them as text if they exist-->
        <?php if (!empty($rec['transcript'])): ?>
            <p><strong>Transcript:</strong> <?= nl2br(safe($rec['transcript'])) ?></p>
        <?php endif; ?>

        <?php if (!empty($rec['ai_notes'])): ?>
            <p><strong>AI Notes:</strong> <?= nl2br(safe($rec['ai_notes'])) ?></p>
        <?php endif; ?>


        <!-- gives the list of comments on YOUR recording -->
        <p><strong><?= $isMine ? 'Comments on your note:' : 'Comments:' ?></strong></p>
        <?php foreach ($comments as $c): ?>
            <div><strong><?= safe($c['author_email']) ?>:</strong> <?= safe($c['comment_text']) ?></div>
        <?php endforeach; ?>

        <!-- gives the list for comments on other recordings -->
        <?php if (!$isMine): ?>
            <form method="POST">
                <input type="hidden" name="recording_id" value="<?= (int) $rec['id'] ?>">
                <textarea name="comment_text" rows="2" placeholder="Leave a review or annotation..." required></textarea>
                <button type="submit">Post Comment</button>
            </form>
        <?php endif; ?>
    </div>
    <br>
    <br>
    <hr>
<?php }

/* connects nav bar and css styling */
require_once 'main.inc.php';
?>

<!-- welcome message -->
<h2>Welcome to your Dashboard, <?= safe($email_name) ?></h2>
<br>

<hr>

<!-- allows you to upload an audio file, which will send a post request to VM2 for it to be saved in the 
database-->
<h3>Upload Audio Recording:</h3>
<form method="POST" enctype="multipart/form-data">
    <input type="file" name="audio" accept="audio/*" required>
    <label><input type="checkbox" name="is_public" value="1"> Make Public</label>
    <button type="submit">Save Recording</button>
</form>
<hr>

<!-- loops through each recording to display its information (if recordings are actually saved) -->
<h3>My Saved Recordings:</h3>
<?php if (empty($myRecordings)): ?>
    <p>No recordings saved yet.</p>
<?php else: ?>
    <?php foreach ($myRecordings as $rec) showRecording($rec, $commentsByRec[$rec['id']] ?? [], true); ?>
<?php endif; ?>

<br>

<!-- also loops through the recordings of others and their recording info -->
<h3>Other Users' Public Notes & Recordings:</h3>
<?php if (empty($otherRecordings)): ?>
    <p>No public recordings from other users yet.</p>
<?php else: ?>
    <?php foreach ($otherRecordings as $rec) showRecording($rec, $commentsByRec[$rec['id']] ?? [], false); ?>
<?php endif; ?>



<p>Finished writing notes? <a href = "logout.php">Logout</a></p>

</body>
</html> <!-- closes the html and body header made in main.inc.php just so it doesn't break or cause an error-->


<?php

/* retrieves the user's session memory so the file knows if the user is logged in,
gives a forbidden error code if the user is logged out */
session_start();
if (!isset($_SESSION['user'])) {
    http_response_code(403);
    exit();
}

/* grabs the recording ID from the url and has the default value as 0 so it is always a safe whole number
(so it doesn't crash) */
$id = (int) ($_GET['id'] ?? 0);

/* sets up curl connection with VM2's recordings_api.php */
$ch = curl_init('http://192.168.112.20/recordings_api.php');
/* configures curl request to use POST, tells VM2 to run 'get_audio' if block, attaches result to a variable */
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, ['action' => 'get_audio', 'id' => $id]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

/* sends POST request to VM2 and saves raw data into a variable*/
$audioBytes  = curl_exec($ch);
/* gets the audio format header that VM2 sent back, defaults as audio/mpeg */
$contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE) ?: 'audio/mpeg';
curl_close($ch);

/* sets the audio format type and streams the audio through browser's audio player */
header('Content-Type: ' . $contentType);
echo $audioBytes;

?>
/* specifies which database to add these tables to */
USE vocality;

/* creates a table in vocality for storing the users' recordings and its data*/
CREATE TABLE IF NOT EXISTS user_recordings(

    /* gives a unique ID to identify, the email of the user, other details about the recording, 
    and is public boolean */
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_email VARCHAR(255) NOT NULL,
    filename VARCHAR(255) NOT NULL,
    mime_type VARCHAR(50) NOT NULL,
    audio_data LONGBLOB NOT NULL,
    transcript TEXT NULL,
    ai_notes TEXT NULL,
    is_public TINYINT(1) NOT NULL DEFAULT 0,


    /* refers to email from user table an deletes all recording data if the user is deleted */
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_email) REFERENCES users(email) ON DELETE CASCADE
);

/* creates a table for storing comments in each user recording */
CREATE TABLE IF NOT EXISTS recording_comments(

    /* gives a unique ID to identify the comment, recoding_id from table above to 
    know which recording is being commented, user email, and the text data */
    id INT AUTO_INCREMENT PRIMARY KEY,
    recording_id INT NOT NULL,
    author_email VARCHAR(255) NOT NULL,
    comment_text TEXT NOT NULL,

    /* timestamp of when it was made, refers to foreign keys in case either the recording or user
    gets deleted*/
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (recording_id) REFERENCES user_recordings(id) ON DELETE CASCADE,
    FOREIGN KEY (author_email) REFERENCES users(email) ON DELETE CASCADE
);
CREATE TABLE Adviser (
    adviser_id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL
);

CREATE TABLE Panelist (
    panelist_id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL
);

CREATE TABLE Project (
    project_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    isCapstone BOOL NOT NULL DEFAULT FALSE,
    section VARCHAR(100),
    leader_name VARCHAR(150),
    groupmate1 VARCHAR(150),
    groupmate2 VARCHAR(150),
    adviser_id INT,
    panelist1_id INT,
    panelist2_id INT,
    project_file VARCHAR(255),
    grade VARCHAR(10),
    email VARCHAR(255),
    password VARCHAR(255),
    CONSTRAINT fk_project_adviser FOREIGN KEY (adviser_id) REFERENCES Adviser(adviser_id),
    CONSTRAINT fk_project_panelist1 FOREIGN KEY (panelist1_id) REFERENCES Panelist(panelist_id),
    CONSTRAINT fk_project_panelist2 FOREIGN KEY (panelist2_id) REFERENCES Panelist(panelist_id)
);

CREATE TABLE Checklist (
    checklist_id INT AUTO_INCREMENT PRIMARY KEY,
    chapter_number ENUM('Title', 'chapter 1', 'chapter 2', 'chapter 3', 'chapter 4', 'chapter 5', 'final revision') NOT NULL,
    project_id INT NOT NULL,
    is_approved INT DEFAULT 0,
    CONSTRAINT fk_checklist_project FOREIGN KEY (project_id) REFERENCES Project(project_id) ON DELETE CASCADE
);

CREATE TABLE Announcement (
    announcement_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    date DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE Comment (
    comment_id INT AUTO_INCREMENT PRIMARY KEY,
    comment TEXT NOT NULL,
    date DATETIME DEFAULT CURRENT_TIMESTAMP,
    commenter ENUM('panelist1', 'panelist2', 'adviser', 'student') NOT NULL,
    project_id INT NOT NULL,
    CONSTRAINT fk_comment_project FOREIGN KEY (project_id) REFERENCES Project(project_id) ON DELETE CASCADE
);

CREATE TABLE Notification (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    content VARCHAR(255) NOT NULL,
    date DATETIME DEFAULT CURRENT_TIMESTAMP,
    is_read BOOL DEFAULT FALSE,
    CONSTRAINT fk_notification_project FOREIGN KEY (project_id) REFERENCES Project(project_id) ON DELETE CASCADE
);
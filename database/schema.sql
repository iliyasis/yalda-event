SET NAMES utf8mb4;
CREATE TABLE events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,title VARCHAR(160) NOT NULL,description TEXT NULL,
 starts_at DATETIME NOT NULL,ends_at DATETIME NOT NULL,timezone VARCHAR(64) NOT NULL DEFAULT 'Asia/Tehran',
 status ENUM('draft','scheduled','active','paused','finished') NOT NULL DEFAULT 'draft',
 poster_url VARCHAR(1000) NULL,post_url VARCHAR(1000) NULL,bale_url VARCHAR(1000) NULL,
 emoji_order CHAR(4) NOT NULL DEFAULT '0123',
 registration_open TINYINT(1) NOT NULL DEFAULT 1,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE participants (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,event_id BIGINT UNSIGNED NOT NULL,student_number VARCHAR(50) NOT NULL,
 full_name VARCHAR(160) NOT NULL,nickname VARCHAR(80) NOT NULL,recovery_hash VARCHAR(255) NOT NULL,
 blocked TINYINT(1) NOT NULL DEFAULT 0,chosen TINYINT NOT NULL DEFAULT 0,
 started_at DATETIME(6) NULL, score_at DATETIME(6) NULL, finished_at DATETIME(6) NULL,
 dawn_seen TINYINT NOT NULL DEFAULT 0,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_student(event_id,student_number),UNIQUE KEY uq_nick(event_id,nickname),
 FOREIGN KEY(event_id) REFERENCES events(id)
) ENGINE=InnoDB;
CREATE TABLE admins (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,username VARCHAR(80) NOT NULL UNIQUE,password_hash VARCHAR(255) NOT NULL,
 role ENUM('superadmin','admin','viewer') NOT NULL DEFAULT 'admin',active TINYINT(1) NOT NULL DEFAULT 1,
 last_login_at DATETIME NULL,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE missions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,event_id BIGINT UNSIGNED NOT NULL,title VARCHAR(160) NOT NULL,
 slug VARCHAR(100) NOT NULL,story TEXT NULL,sort_order INT NOT NULL,max_points INT NOT NULL DEFAULT 0,active TINYINT(1) NOT NULL DEFAULT 1,
 artifact VARCHAR(64) NULL,hint_cost INT NOT NULL DEFAULT 20,
 UNIQUE KEY uq_mission_slug(event_id,slug),FOREIGN KEY(event_id) REFERENCES events(id)
) ENGINE=InnoDB;
CREATE TABLE challenges (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,mission_id BIGINT UNSIGNED NOT NULL,code VARCHAR(40) NOT NULL,
 title VARCHAR(160) NOT NULL,prompt TEXT NOT NULL,challenge_type VARCHAR(60) NOT NULL DEFAULT 'text',
 answer_type VARCHAR(40) NOT NULL DEFAULT 'text',normalization_mode VARCHAR(40) NOT NULL DEFAULT 'case_insensitive',
 points INT NOT NULL DEFAULT 0,sort_order INT NOT NULL,active TINYINT(1) NOT NULL DEFAULT 1,
 UNIQUE KEY uq_challenge_code(mission_id,code),FOREIGN KEY(mission_id) REFERENCES missions(id)
) ENGINE=InnoDB;
CREATE TABLE mission_variant_groups (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,mission_id BIGINT UNSIGNED NOT NULL,code VARCHAR(60) NOT NULL,
 description VARCHAR(255) NULL,active TINYINT(1) NOT NULL DEFAULT 1,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_group(mission_id,code),FOREIGN KEY(mission_id) REFERENCES missions(id)
) ENGINE=InnoDB;
CREATE TABLE challenge_variants (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,challenge_id BIGINT UNSIGNED NOT NULL,variant_group_id BIGINT UNSIGNED NOT NULL,
 code VARCHAR(80) NOT NULL,payload_json JSON NOT NULL,options_json JSON NULL,hint TEXT NULL,active TINYINT(1) NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,UNIQUE KEY uq_challenge_group(challenge_id,variant_group_id),
 FOREIGN KEY(challenge_id) REFERENCES challenges(id),FOREIGN KEY(variant_group_id) REFERENCES mission_variant_groups(id)
) ENGINE=InnoDB;
CREATE TABLE challenge_variant_answers (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,variant_id BIGINT UNSIGNED NOT NULL,answer_digest CHAR(64) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,UNIQUE KEY uq_variant_digest(variant_id,answer_digest),
 FOREIGN KEY(variant_id) REFERENCES challenge_variants(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE mission_progress (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,participant_id BIGINT UNSIGNED NOT NULL,mission_id BIGINT UNSIGNED NOT NULL,
 status ENUM('locked','available','in_progress','completed') NOT NULL DEFAULT 'locked',score_earned INT NOT NULL DEFAULT 0,
 started_at DATETIME NULL,story_step INT NOT NULL DEFAULT 0,story_done TINYINT NOT NULL DEFAULT 0,completed_at DATETIME NULL,variant_group_id BIGINT UNSIGNED NULL,
 UNIQUE KEY uq_part_mission(participant_id,mission_id),FOREIGN KEY(participant_id) REFERENCES participants(id) ON DELETE CASCADE,
 FOREIGN KEY(mission_id) REFERENCES missions(id),FOREIGN KEY(variant_group_id) REFERENCES mission_variant_groups(id)
) ENGINE=InnoDB;
CREATE TABLE variant_group_allocations (
 participant_id BIGINT UNSIGNED NOT NULL,mission_id BIGINT UNSIGNED NOT NULL,variant_group_id BIGINT UNSIGNED NOT NULL,
 assigned_at DATETIME NOT NULL,PRIMARY KEY(participant_id,mission_id),INDEX idx_allocation_group(variant_group_id),
 FOREIGN KEY(participant_id) REFERENCES participants(id) ON DELETE CASCADE,FOREIGN KEY(mission_id) REFERENCES missions(id),
 FOREIGN KEY(variant_group_id) REFERENCES mission_variant_groups(id)
) ENGINE=InnoDB;
CREATE TABLE challenge_progress (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,participant_id BIGINT UNSIGNED NOT NULL,challenge_id BIGINT UNSIGNED NOT NULL,
 variant_id BIGINT UNSIGNED NOT NULL,score_awarded INT NOT NULL DEFAULT 0,completed_at DATETIME NULL,
 UNIQUE KEY uq_part_challenge(participant_id,challenge_id),FOREIGN KEY(participant_id) REFERENCES participants(id) ON DELETE CASCADE,
 FOREIGN KEY(challenge_id) REFERENCES challenges(id),FOREIGN KEY(variant_id) REFERENCES challenge_variants(id)
) ENGINE=InnoDB;
CREATE TABLE submissions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,participant_id BIGINT UNSIGNED NOT NULL,challenge_id BIGINT UNSIGNED NOT NULL,
 variant_id BIGINT UNSIGNED NOT NULL,submitted_answer VARCHAR(1500) NOT NULL,is_correct TINYINT(1) NOT NULL,
 score_awarded INT NOT NULL DEFAULT 0,submitted_at DATETIME NOT NULL,INDEX idx_sub_pid_time(participant_id,submitted_at),
 FOREIGN KEY(participant_id) REFERENCES participants(id) ON DELETE CASCADE,FOREIGN KEY(challenge_id) REFERENCES challenges(id),
 FOREIGN KEY(variant_id) REFERENCES challenge_variants(id)
) ENGINE=InnoDB;
CREATE TABLE hint_usages (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,participant_id BIGINT UNSIGNED NOT NULL,mission_id BIGINT UNSIGNED NOT NULL,
 variant_id BIGINT UNSIGNED NOT NULL,cost INT NOT NULL,used_at DATETIME NOT NULL,UNIQUE KEY uq_hint(participant_id,mission_id),
 FOREIGN KEY(participant_id) REFERENCES participants(id) ON DELETE CASCADE,FOREIGN KEY(mission_id) REFERENCES missions(id),
 FOREIGN KEY(variant_id) REFERENCES challenge_variants(id)
) ENGINE=InnoDB;
CREATE TABLE audit_logs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,admin_id BIGINT UNSIGNED NULL,action VARCHAR(100) NOT NULL,details TEXT NULL,
 ip_address VARCHAR(45) NULL,created_at DATETIME NOT NULL,INDEX idx_audit_created(created_at),
 FOREIGN KEY(admin_id) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE TABLE trail_unlocks (
 participant_id BIGINT UNSIGNED NOT NULL,variant_id BIGINT UNSIGNED NOT NULL,
 PRIMARY KEY(participant_id,variant_id),
 FOREIGN KEY(participant_id) REFERENCES participants(id) ON DELETE CASCADE,
 FOREIGN KEY(variant_id) REFERENCES challenge_variants(id) ON DELETE CASCADE
) ENGINE=InnoDB;

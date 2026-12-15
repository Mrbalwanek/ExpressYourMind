CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL DEFAULT '',
  is_demo TINYINT(1) NOT NULL DEFAULT 0,
  xp INT NOT NULL DEFAULT 0,
  streak INT NOT NULL DEFAULT 1,
  preferred_lang VARCHAR(5) NOT NULL DEFAULT 'en',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sessions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  topic VARCHAR(200) NOT NULL,
  mode VARCHAR(20) NOT NULL DEFAULT 'voice',
  pressure_mode VARCHAR(20) NOT NULL DEFAULT 'chill',
  language VARCHAR(5) NOT NULL DEFAULT 'en',
  transcript MEDIUMTEXT,
  score TINYINT UNSIGNED NOT NULL DEFAULT 0,
  hesitations_count INT NOT NULL DEFAULT 0,
  panic_resets_used INT NOT NULL DEFAULT 0,
  duration_sec INT NOT NULL DEFAULT 0,
  ai_feedback_json MEDIUMTEXT,
  defense_used TINYINT(1) NOT NULL DEFAULT 0,
  jargon_used TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_sessions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS knowledge_gaps (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  session_id INT NULL,
  topic VARCHAR(200) NOT NULL,
  concept_text TEXT NOT NULL,
  status ENUM('open','mastered') NOT NULL DEFAULT 'open',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_gaps_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Demo Account
INSERT IGNORE INTO users (id, name, email, password_hash, is_demo, xp, streak, preferred_lang)
VALUES (1, 'Alex (Demo Student)', 'demo@expressyourmind.app', '', 1, 340, 4, 'en');

INSERT IGNORE INTO sessions (id, user_id, topic, mode, pressure_mode, language, transcript, score, hesitations_count, panic_resets_used, duration_sec, ai_feedback_json, created_at)
VALUES
(1, 1, 'Cellular Respiration', 'voice', 'exam', 'en',
 'Cells take in glucose and oxygen to make energy. It happens in mitochondria... umm I forgot the exact steps after glycolysis.',
 54, 4, 1, 48,
 '{"score":54,"summary":"Good core intuition about mitochondria, but lost momentum during the middle stages.","nailed":["Mentioned glucose + oxygen as inputs","Correctly identified mitochondria"],"unclear":["Skipped how pyruvate enters the Krebs cycle"],"missing":["ATP yield (~30-32 ATP)","Electron Transport Chain role"],"followup_question":"What happens inside the Electron Transport Chain at the final step?"}',
 DATE_SUB(NOW(), INTERVAL 3 DAY)),

(2, 1, 'Cellular Respiration', 'typed', 'exam', 'en',
 'Glycolysis splits glucose in the cytoplasm into pyruvate. Then the Krebs cycle produces electron carriers NADH and FADH2, and the Electron Transport Chain creates most of the ATP using oxygen.',
 84, 1, 0, 55,
 '{"score":84,"summary":"Huge jump in clarity and calm pacing! Much fewer pauses.","nailed":["Explained Glycolysis location","Named Krebs cycle and Electron Transport Chain","Connected oxygen to final ATP generation"],"unclear":["Exact ATP count could be mentioned"],"missing":["Total ATP yield (~30-32 ATP)"],"followup_question":"Why does ATP production drop sharply if oxygen is missing?"}',
 DATE_SUB(NOW(), INTERVAL 2 DAY)),

(3, 1, 'Causes of World War I', 'voice', 'exam', 'en',
 'It started after Archduke Franz Ferdinand was assassinated. Countries had alliances so everyone got pulled into war quickly.',
 68, 3, 1, 42,
 '{"score":68,"summary":"Solid starting trigger, great use of the breathing reset to finish the alliance explanation.","nailed":["Assassination trigger in Sarajevo","Alliance chain reaction"],"unclear":["Background tensions before 1914"],"missing":["Militarism & Arms Race","Imperialism & colonial rivalry"],"followup_question":"Besides alliances, how did nationalism in the Balkans raise tensions before 1914?"}',
 DATE_SUB(NOW(), INTERVAL 1 DAY)),

(4, 1, 'Binary Search Algorithm', 'typed', 'chill', 'en',
 'Binary search works on a sorted array. You check the middle element: if target is smaller, search the left half; if larger, search the right half. Time complexity is O(log n).',
 92, 0, 0, 39,
 '{"score":92,"summary":"Crystal clear explanation with zero hesitation!","nailed":["Sorted array requirement","Divide-and-conquer middle split","Correct O(log n) complexity"],"unclear":["Base case when element is not found"],"missing":["Handling empty array / loop termination condition"],"followup_question":"What happens if you try to run binary search on an unsorted list?"}',
 NOW());

INSERT IGNORE INTO knowledge_gaps (id, user_id, session_id, topic, concept_text, status)
VALUES
(1, 1, 2, 'Cellular Respiration', 'Total ATP yield (~30-32 ATP per glucose molecule)', 'open'),
(2, 1, 3, 'Causes of World War I', 'Militarism & European naval arms race before 1914', 'open'),
(3, 1, 3, 'Causes of World War I', 'Imperialism and competition over colonies', 'open'),
(4, 1, 1, 'Cellular Respiration', 'Electron Transport Chain as the main ATP producer', 'mastered');
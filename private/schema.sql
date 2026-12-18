SET NAMES utf8mb4;
ALTER DATABASE CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
SET default_storage_engine=InnoDB;
CREATE TABLE users(id INT PRIMARY KEY AUTO_INCREMENT, login VARCHAR(80) UNIQUE NOT NULL, mobile CHAR(11) NOT NULL, pass VARCHAR(255) NOT NULL, reset_required BOOLEAN DEFAULT 1, revision INT DEFAULT 1);
CREATE TABLE representatives(id INT PRIMARY KEY AUTO_INCREMENT, national CHAR(10) UNIQUE NOT NULL, full_name VARCHAR(150) NOT NULL,mobile CHAR(11) NOT NULL,profile TEXT NOT NULL);
CREATE TABLE contract_templates(id INT PRIMARY KEY AUTO_INCREMENT,title VARCHAR(120) NOT NULL,body MEDIUMTEXT NOT NULL);
CREATE TABLE contracts(id INT PRIMARY KEY AUTO_INCREMENT, rep INT NOT NULL, creator INT NOT NULL,parent_id INT, token_hash CHAR(64) NOT NULL UNIQUE, nonce CHAR(32) NOT NULL, tracking CHAR(32) NOT NULL UNIQUE, snapshot MEDIUMTEXT NOT NULL, created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, state ENUM('open','review','final','cancel') NOT NULL DEFAULT 'open', reason TEXT, INDEX(state,created), FOREIGN KEY(rep) REFERENCES representatives(id), FOREIGN KEY(creator) REFERENCES users(id), FOREIGN KEY(parent_id) REFERENCES contracts(id));
CREATE TABLE contract_signatures(contract_id INT, party ENUM('rep','admin'), image MEDIUMBLOB NOT NULL,signed_at DATETIME DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(contract_id,party), FOREIGN KEY(contract_id) REFERENCES contracts(id));
CREATE TABLE documents(contract_id INT PRIMARY KEY, pdf LONGBLOB NOT NULL, digest CHAR(64) NOT NULL, FOREIGN KEY(contract_id) REFERENCES contracts(id));
CREATE TABLE otp_codes(contract_id INT,party VARCHAR(8), binding CHAR(64),digest CHAR(64),expires BIGINT,attempts INT DEFAULT 0,verified BOOLEAN DEFAULT 0, PRIMARY KEY(contract_id,party), FOREIGN KEY(contract_id) REFERENCES contracts(id));
CREATE TABLE contract_events(id BIGINT PRIMARY KEY AUTO_INCREMENT,contract_id INT, actor VARCHAR(80), detail TEXT,ip VARCHAR(45), happened DATETIME DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(contract_id) REFERENCES contracts(id));
CREATE TABLE system_settings(setting VARCHAR(50) PRIMARY KEY,val TEXT);
INSERT INTO system_settings VALUES('store','ایران تک سل'),('sms','test');
CREATE TABLE sms_logs(id BIGINT PRIMARY KEY AUTO_INCREMENT, contract_id INT, mobile CHAR(11), mode VARCHAR(12), sent BIGINT, INDEX(mobile,sent),FOREIGN KEY(contract_id) REFERENCES contracts(id));
CREATE TABLE limits(bucket CHAR(64) PRIMARY KEY, since_time BIGINT, hits INT);
DELIMITER //
CREATE TRIGGER locked_contract BEFORE UPDATE ON contracts FOR EACH ROW BEGIN IF OLD.state IN ('final','cancel') OR BINARY OLD.snapshot <> BINARY NEW.snapshot THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Locked'; END IF; END//
CREATE TRIGGER fixed_pdf BEFORE UPDATE ON documents FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Locked'//
CREATE TRIGGER fixed_signature BEFORE UPDATE ON contract_signatures FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Locked'//
DELIMITER ;

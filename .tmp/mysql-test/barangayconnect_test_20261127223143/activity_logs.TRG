TYPE=TRIGGERS
triggers='CREATE DEFINER=`root`@`localhost` TRIGGER activity_logs_no_update BEFORE UPDATE ON activity_logs FOR EACH ROW SIGNAL SQLSTATE \'45000\' SET MESSAGE_TEXT=\'Activity logs are append-only\'' 'CREATE DEFINER=`root`@`localhost` TRIGGER activity_logs_no_delete BEFORE DELETE ON activity_logs FOR EACH ROW SIGNAL SQLSTATE \'45000\' SET MESSAGE_TEXT=\'Activity logs are append-only\''
sql_modes=1411383296 1411383296
definers='root@localhost' 'root@localhost'
client_cs_names='utf8mb4' 'utf8mb4'
connection_cl_names='utf8mb4_general_ci' 'utf8mb4_general_ci'
db_cl_names='utf8mb4_unicode_ci' 'utf8mb4_unicode_ci'
created=1795815103471713 1795815103476711

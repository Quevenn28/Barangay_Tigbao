TYPE=TRIGGERS
triggers='CREATE DEFINER=`root`@`localhost` TRIGGER payments_no_update BEFORE UPDATE ON payment_transactions FOR EACH ROW SIGNAL SQLSTATE \'45000\' SET MESSAGE_TEXT=\'Use documented reversal - original payments are immutable\'' 'CREATE DEFINER=`root`@`localhost` TRIGGER payments_no_delete BEFORE DELETE ON payment_transactions FOR EACH ROW SIGNAL SQLSTATE \'45000\' SET MESSAGE_TEXT=\'Payment records cannot be deleted\''
sql_modes=1411383296 1411383296
definers='root@localhost' 'root@localhost'
client_cs_names='utf8mb4' 'utf8mb4'
connection_cl_names='utf8mb4_general_ci' 'utf8mb4_general_ci'
db_cl_names='utf8mb4_unicode_ci' 'utf8mb4_unicode_ci'
created=1795660562114191 1795660562119499

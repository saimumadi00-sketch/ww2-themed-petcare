-- Run once on a database imported from an older myhmsdb.sql (fresh imports already include this).
-- Password hashes are 60+ characters, so the old varchar(30/50) columns cut them off.
ALTER TABLE `admintb` MODIFY `password` varchar(255) NOT NULL, ADD PRIMARY KEY (`username`);
ALTER TABLE `doctb` MODIFY `password` varchar(255) NOT NULL, ADD PRIMARY KEY (`email`), ADD UNIQUE KEY `username` (`username`);
ALTER TABLE `petreg` MODIFY `password` varchar(255) NOT NULL, MODIFY `confirm_password` varchar(255) NOT NULL;
ALTER TABLE `prescriptions` ADD PRIMARY KEY (`appointment_id`);
ALTER TABLE `contact` ADD `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY FIRST;

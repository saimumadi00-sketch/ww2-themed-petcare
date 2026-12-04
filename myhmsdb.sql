SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";

-- --------------------------------------------------------
-- Table structure for `admintb` (no change needed here)
-- --------------------------------------------------------

CREATE TABLE `admintb` (
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

INSERT INTO `admintb` (`username`, `password`) VALUES
('admin', 'admin123');

-- --------------------------------------------------------
-- Table structure for `appointmenttb` (modified for pet care)
-- --------------------------------------------------------

CREATE TABLE `appointmenttb` (
  `pet_id` int(11) NOT NULL,
  `appointment_id` int(11) NOT NULL,
  `pet_name` varchar(20) NOT NULL,
  `species` varchar(20) NOT NULL,
  `breed` varchar(20) DEFAULT NULL,
  `owner_email` varchar(30) NOT NULL,
  `owner_contact` varchar(10) NOT NULL,
  `veterinarian` varchar(30) NOT NULL,
  `vet_fees` int(5) NOT NULL,
  `appointment_date` date NOT NULL,
  `appointment_time` time NOT NULL,
  `owner_status` int(5) NOT NULL,
  `veterinarianStatus` int(5) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

INSERT INTO `appointmenttb` (`pet_id`, `appointment_id`, `pet_name`, `species`, `breed`, `owner_email`, `owner_contact`, `veterinarian`, `vet_fees`, `appointment_date`, `appointment_time`, `owner_status`, `veterinarianStatus`) VALUES
(1, 1, 'Buddy', 'Dog', 'Golden Retriever', 'owner1@gmail.com', '8838489464', 'Dr. Smith', 500, '2020-02-14', '10:00:00', 1, 0),
(2, 2, 'Mittens', 'Cat', 'Siamese', 'owner2@gmail.com', '8838489465', 'Dr. Lee', 600, '2020-02-15', '11:00:00', 1, 1);

-- --------------------------------------------------------
-- Table structure for `contact` (no major changes needed)
-- --------------------------------------------------------

CREATE TABLE `contact` (
  `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `name` varchar(30) NOT NULL,
  `email` text NOT NULL,
  `contact` varchar(10) NOT NULL,
  `message` varchar(200) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

INSERT INTO `contact` (`name`, `email`, `contact`, `message`) VALUES
('John', 'john@gmail.com', '7896677554', 'Question about pet care');

-- --------------------------------------------------------
-- Table structure for `doctb` (adapted for veterinarians)
-- --------------------------------------------------------

CREATE TABLE `doctb` (
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(50) NOT NULL,
  `spec` varchar(50) NOT NULL,
  `vet_fees` int(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

INSERT INTO `doctb` (`username`, `password`, `email`, `spec`, `vet_fees`) VALUES
('DrSmith', 'password123', 'drsmith@gmail.com', 'General Veterinarian', 500),
('DrLee', 'password456', 'drlee@gmail.com', 'Feline Specialist', 600);

-- --------------------------------------------------------
-- Table structure for `petreg` (modified from `patreg` to store pet data)
-- --------------------------------------------------------

CREATE TABLE `petreg` (
  `pet_id` int(11) NOT NULL,
  `pet_name` varchar(20) NOT NULL,
  `species` varchar(20) NOT NULL,
  `breed` varchar(20) DEFAULT NULL,
  `owner_email` varchar(30) NOT NULL,
  `owner_contact` varchar(10) NOT NULL,
  `password` varchar(255) NOT NULL,
  `confirm_password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

INSERT INTO `petreg` (`pet_id`, `pet_name`, `species`, `breed`, `owner_email`, `owner_contact`, `password`, `confirm_password`) VALUES
(1,'Buddy', 'Dog', 'Golden Retriever', 'john@gmail.com', '9876543210', 'ownerpass', 'ownerpass');

-- --------------------------------------------------------
-- Table structure for `prescriptions` (modified for pet prescriptions)
-- --------------------------------------------------------

CREATE TABLE `prescriptions` (
  `veterinarian` varchar(50) NOT NULL,
  `pet_id` int(11) NOT NULL,
  `appointment_id` int(11) NOT NULL,
  `pet_name` varchar(50) NOT NULL,
  `species` varchar(50) NOT NULL,
  `appointment_date` date NOT NULL,
  `appointment_time` time NOT NULL,
  `diagnosis` varchar(250) NOT NULL,
  `allergies` varchar(250) NOT NULL,
  `treatment_plan` varchar(1000) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

INSERT INTO `prescriptions` (`veterinarian`, `pet_id`, `appointment_id`, `pet_name`, `species`, `appointment_date`, `appointment_time`, `diagnosis`, `allergies`, `treatment_plan`) VALUES
('Dr. Smith', 1, 1, 'Buddy', 'Dog', '2020-02-14', '10:00:00', 'Fever', 'None', 'Antibiotics prescribed, rest required.');

-- --------------------------------------------------------
-- Indexes and auto-increments
-- --------------------------------------------------------

ALTER TABLE `appointmenttb`
  ADD PRIMARY KEY (`appointment_id`);

ALTER TABLE `petreg`
  ADD PRIMARY KEY (`pet_id`);

ALTER TABLE `admintb`
  ADD PRIMARY KEY (`username`);

ALTER TABLE `doctb`
  ADD PRIMARY KEY (`email`),
  ADD UNIQUE KEY `username` (`username`);

ALTER TABLE `prescriptions`
  ADD PRIMARY KEY (`appointment_id`);

ALTER TABLE `appointmenttb`
  MODIFY `appointment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

ALTER TABLE `petreg`
  MODIFY `pet_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

COMMIT;

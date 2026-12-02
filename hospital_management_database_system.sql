-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 20, 2026 at 11:40 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `hospital_management_database_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `admission`
--

CREATE TABLE `admission` (
  `Admission_ID` int(11) NOT NULL,
  `Admission_Date` date DEFAULT NULL,
  `Discharge_Date` date DEFAULT NULL,
  `Patient_ID` int(11) NOT NULL,
  `Room_ID` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Triggers `admission`
--
DELIMITER $$
CREATE TRIGGER `trg_CheckRoomAvailability` BEFORE INSERT ON `admission` FOR EACH ROW BEGIN     DECLARE v_status VARCHAR(20);     SELECT Availability_Status INTO v_status FROM room WHERE Room_ID = NEW.Room_ID;     IF v_status = 'Unavailable' OR v_status = 'Occupied' THEN         SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Error: Room is currently occupied or unavailable.';     END IF; END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_UpdateRoomOnAdmission` AFTER INSERT ON `admission` FOR EACH ROW BEGIN
    IF NEW.Discharge_Date IS NULL THEN
        UPDATE room SET Availability_Status = 'Occupied' WHERE Room_ID = NEW.Room_ID;
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_UpdateRoomOnDischarge` AFTER UPDATE ON `admission` FOR EACH ROW BEGIN     IF NEW.Discharge_Date IS NOT NULL AND OLD.Discharge_Date IS NULL THEN         UPDATE room SET Availability_Status = 'Available' WHERE Room_ID = NEW.Room_ID;     END IF; END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `appointment`
--

CREATE TABLE `appointment` (
  `Appointment_ID` int(11) NOT NULL,
  `Appointment_Date` date DEFAULT NULL,
  `Appointment_Time` time DEFAULT NULL,
  `Purpose` varchar(255) DEFAULT NULL,
  `Status` varchar(20) DEFAULT 'Scheduled',
  `Consultation_Notes` text DEFAULT NULL,
  `Patient_ID` int(11) NOT NULL,
  `Doctor_ID` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `bill`
--

CREATE TABLE `bill` (
  `Bill_ID` int(11) NOT NULL,
  `Bill_Date` date DEFAULT curdate(),
  `Total_Charge` decimal(10,2) NOT NULL DEFAULT 0.00,
  `Discount` decimal(10,2) DEFAULT 0.00,
  `Tax` decimal(10,2) DEFAULT 0.00,
  `Final_Amount` decimal(10,2) DEFAULT 0.00,
  `Payment_Method` varchar(50) DEFAULT 'Cash',
  `Payment_Status` varchar(20) DEFAULT 'Unpaid',
  `Patient_ID` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Triggers `bill`
--
DELIMITER $$
CREATE TRIGGER `trg_CalculateFinalBill_Insert` BEFORE INSERT ON `bill` FOR EACH ROW BEGIN
    SET NEW.Final_Amount = NEW.Total_Charge + NEW.Tax - NEW.Discount;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_RecalculateFinalBill_Update` BEFORE UPDATE ON `bill` FOR EACH ROW BEGIN     SET NEW.Final_Amount = NEW.Total_Charge + NEW.Tax - NEW.Discount; END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `department`
--

CREATE TABLE `department` (
  `Department_ID` int(11) NOT NULL,
  `Department_Name` varchar(100) NOT NULL,
  `Location` varchar(255) DEFAULT NULL,
  `Contact_Number` varchar(20) DEFAULT NULL,
  `Head_Of_Department` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `department`
--

INSERT INTO `department` (`Department_ID`, `Department_Name`, `Location`, `Contact_Number`, `Head_Of_Department`) VALUES
(1, 'Cardiology', 'Building A, Floor 2', '01711111111', 'Dr. Hasan Ali'),
(2, 'Neurology', 'Building B, Floor 3', '01822222222', 'Dr. Nabila Islam'),
(3, 'Orthopedics', 'Building A, Floor 1', '01933333333', 'Dr. Imran Hossain'),
(4, 'Pediatrics', 'Building C, Floor 1', '01644444444', 'Dr. Farhana Yasmin'),
(5, 'Emergency', 'Building A, Ground Floor', '01555555555', 'Dr. Tanvir Ahmed');

-- --------------------------------------------------------

--
-- Table structure for table `doctor`
--

CREATE TABLE `doctor` (
  `Doctor_ID` int(11) NOT NULL,
  `User_ID` int(11) DEFAULT NULL,
  `Full_Name` varchar(100) NOT NULL,
  `Specialization` varchar(100) DEFAULT NULL,
  `Phone_Number` varchar(20) DEFAULT NULL,
  `Email` varchar(100) DEFAULT NULL,
  `Qualification` varchar(100) DEFAULT NULL,
  `Joining_Date` date DEFAULT NULL,
  `Consultation_Fee` decimal(10,2) DEFAULT 0.00,
  `Employment_Status` varchar(20) DEFAULT 'Active',
  `Department_ID` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `doctor`
--

INSERT INTO `doctor` (`Doctor_ID`, `User_ID`, `Full_Name`, `Specialization`, `Phone_Number`, `Email`, `Qualification`, `Joining_Date`, `Consultation_Fee`, `Employment_Status`, `Department_ID`) VALUES
(101, 2, 'Dr. Hasan Ali', 'Cardiologist', '01711111111', 'hasan@hospital.com', 'MBBS, FCPS', '2020-01-15', 1500.00, 'Active', 1),
(102, 3, 'Dr. Nabila Islam', 'Neurologist', '01822222222', 'nabila@hospital.com', 'MBBS, MD', '2021-06-01', 1200.00, 'Active', 2);

-- --------------------------------------------------------

--
-- Table structure for table `patient`
--

CREATE TABLE `patient` (
  `Patient_ID` int(11) NOT NULL,
  `User_ID` int(11) DEFAULT NULL,
  `Full_Name` varchar(100) NOT NULL,
  `Gender` varchar(10) DEFAULT NULL,
  `Date_Of_Birth` date DEFAULT NULL,
  `Blood_Group` varchar(5) DEFAULT NULL,
  `Address` varchar(255) DEFAULT NULL,
  `Phone_Number` varchar(20) DEFAULT NULL,
  `Emergency_Contact` varchar(20) DEFAULT NULL,
  `Registration_Date` date DEFAULT curdate()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `patient`
--

INSERT INTO `patient` (`Patient_ID`, `User_ID`, `Full_Name`, `Gender`, `Date_Of_Birth`, `Blood_Group`, `Address`, `Phone_Number`, `Emergency_Contact`, `Registration_Date`) VALUES
(201, 4, 'Rahim Rahman', 'Male', '1988-04-12', 'A+', 'Dhanmondi, Dhaka', '01711111111', '01700000000', '2026-01-10');

-- --------------------------------------------------------

--
-- Table structure for table `room`
--

CREATE TABLE `room` (
  `Room_ID` int(11) NOT NULL,
  `Room_Number` varchar(20) NOT NULL,
  `Room_Type` varchar(50) DEFAULT NULL,
  `Capacity` int(11) DEFAULT 1,
  `Daily_Charge` decimal(10,2) DEFAULT 0.00,
  `Availability_Status` varchar(20) DEFAULT 'Available'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `room`
--

INSERT INTO `room` (`Room_ID`, `Room_Number`, `Room_Type`, `Capacity`, `Daily_Charge`, `Availability_Status`) VALUES
(401, 'R-101', 'Cabin', 1, 5000.00, 'Available'),
(402, 'R-102', 'General Ward', 4, 1500.00, 'Available'),
(403, 'ICU-1', 'ICU', 1, 15000.00, 'Available');

-- --------------------------------------------------------

--
-- Table structure for table `treatment`
--

CREATE TABLE `treatment` (
  `Treatment_ID` int(11) NOT NULL,
  `Diagnosis_Details` text DEFAULT NULL,
  `Prescribed_Medicines` text DEFAULT NULL,
  `Treatment_Date` date DEFAULT curdate(),
  `Followup_Instructions` text DEFAULT NULL,
  `Patient_ID` int(11) NOT NULL,
  `Doctor_ID` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','doctor','patient') NOT NULL DEFAULT 'patient',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `fullname`, `email`, `password`, `role`, `created_at`) VALUES
(1, 'System Admin', 'admin@hospital.com', '$2y$10$w6eN2bV9U7L9Xo8A.61z.uHqIeR8gS9/rJt4yB3sM7wG0g1rU6aKi', 'admin', '2026-08-20 21:29:32'),
(2, 'Dr. Hasan Ali', 'hasan@hospital.com', '$2y$10$w6eN2bV9U7L9Xo8A.61z.uHqIeR8gS9/rJt4yB3sM7wG0g1rU6aKi', 'doctor', '2026-08-20 21:29:32'),
(3, 'Dr. Nabila Islam', 'nabila@hospital.com', '$2y$10$w6eN2bV9U7L9Xo8A.61z.uHqIeR8gS9/rJt4yB3sM7wG0g1rU6aKi', 'doctor', '2026-08-20 21:29:32'),
(4, 'Rahim Rahman', 'rahim@gmail.com', '$2y$10$w6eN2bV9U7L9Xo8A.61z.uHqIeR8gS9/rJt4yB3sM7wG0g1rU6aKi', 'patient', '2026-08-20 21:29:32');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admission`
--
ALTER TABLE `admission`
  ADD PRIMARY KEY (`Admission_ID`),
  ADD KEY `idx_adm_patient` (`Patient_ID`),
  ADD KEY `idx_adm_room` (`Room_ID`);

--
-- Indexes for table `appointment`
--
ALTER TABLE `appointment`
  ADD PRIMARY KEY (`Appointment_ID`),
  ADD KEY `idx_app_patient` (`Patient_ID`),
  ADD KEY `idx_app_doctor` (`Doctor_ID`);

--
-- Indexes for table `bill`
--
ALTER TABLE `bill`
  ADD PRIMARY KEY (`Bill_ID`),
  ADD KEY `idx_bill_patient` (`Patient_ID`);

--
-- Indexes for table `department`
--
ALTER TABLE `department`
  ADD PRIMARY KEY (`Department_ID`);

--
-- Indexes for table `doctor`
--
ALTER TABLE `doctor`
  ADD PRIMARY KEY (`Doctor_ID`),
  ADD UNIQUE KEY `Email` (`Email`),
  ADD KEY `idx_doc_dept` (`Department_ID`),
  ADD KEY `idx_doc_user` (`User_ID`);

--
-- Indexes for table `patient`
--
ALTER TABLE `patient`
  ADD PRIMARY KEY (`Patient_ID`),
  ADD KEY `idx_patient_user` (`User_ID`);

--
-- Indexes for table `room`
--
ALTER TABLE `room`
  ADD PRIMARY KEY (`Room_ID`),
  ADD UNIQUE KEY `Room_Number` (`Room_Number`);

--
-- Indexes for table `treatment`
--
ALTER TABLE `treatment`
  ADD PRIMARY KEY (`Treatment_ID`),
  ADD KEY `idx_treat_patient` (`Patient_ID`),
  ADD KEY `idx_treat_doctor` (`Doctor_ID`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admission`
--
ALTER TABLE `admission`
  MODIFY `Admission_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `appointment`
--
ALTER TABLE `appointment`
  MODIFY `Appointment_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `bill`
--
ALTER TABLE `bill`
  MODIFY `Bill_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `department`
--
ALTER TABLE `department`
  MODIFY `Department_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `doctor`
--
ALTER TABLE `doctor`
  MODIFY `Doctor_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=103;

--
-- AUTO_INCREMENT for table `patient`
--
ALTER TABLE `patient`
  MODIFY `Patient_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=202;

--
-- AUTO_INCREMENT for table `room`
--
ALTER TABLE `room`
  MODIFY `Room_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=404;

--
-- AUTO_INCREMENT for table `treatment`
--
ALTER TABLE `treatment`
  MODIFY `Treatment_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admission`
--
ALTER TABLE `admission`
  ADD CONSTRAINT `fk_adm_patient` FOREIGN KEY (`Patient_ID`) REFERENCES `patient` (`Patient_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_adm_room` FOREIGN KEY (`Room_ID`) REFERENCES `room` (`Room_ID`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `appointment`
--
ALTER TABLE `appointment`
  ADD CONSTRAINT `fk_app_doctor` FOREIGN KEY (`Doctor_ID`) REFERENCES `doctor` (`Doctor_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_app_patient` FOREIGN KEY (`Patient_ID`) REFERENCES `patient` (`Patient_ID`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `bill`
--
ALTER TABLE `bill`
  ADD CONSTRAINT `fk_bill_patient` FOREIGN KEY (`Patient_ID`) REFERENCES `patient` (`Patient_ID`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `doctor`
--
ALTER TABLE `doctor`
  ADD CONSTRAINT `fk_doctor_department` FOREIGN KEY (`Department_ID`) REFERENCES `department` (`Department_ID`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_doctor_user` FOREIGN KEY (`User_ID`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `patient`
--
ALTER TABLE `patient`
  ADD CONSTRAINT `fk_patient_user` FOREIGN KEY (`User_ID`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `treatment`
--
ALTER TABLE `treatment`
  ADD CONSTRAINT `fk_treat_doctor` FOREIGN KEY (`Doctor_ID`) REFERENCES `doctor` (`Doctor_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_treat_patient` FOREIGN KEY (`Patient_ID`) REFERENCES `patient` (`Patient_ID`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

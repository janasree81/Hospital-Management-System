-- Hospital Management System Database
-- phpMyAdmin SQL Dump

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

-- Create Database
CREATE DATABASE IF NOT EXISTS `edoc`;
USE `edoc`;

-- Table: admin
DROP TABLE IF EXISTS `admin`;
CREATE TABLE `admin` (
  `aemail` varchar(255) NOT NULL,
  `apassword` varchar(255) DEFAULT NULL,
  `aname` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`aemail`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

INSERT INTO `admin` VALUES ('admin@edoc.com', '123', 'Administrator');

-- Table: webuser
DROP TABLE IF EXISTS `webuser`;
CREATE TABLE `webuser` (
  `email` varchar(255) NOT NULL,
  `usertype` char(1) DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

INSERT INTO `webuser` VALUES 
('admin@edoc.com', 'a'),
('doctor@edoc.com', 'd'),
('patient@edoc.com', 'p');

-- Table: specialties
DROP TABLE IF EXISTS `specialties`;
CREATE TABLE `specialties` (
  `id` int(2) NOT NULL,
  `sname` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

INSERT INTO `specialties` VALUES
(1, 'General Practitioner'),
(2, 'Cardiology'),
(3, 'Neurology'),
(4, 'Orthopedics'),
(5, 'Dermatology'),
(6, 'Pediatrics'),
(7, 'Psychiatry'),
(8, 'Ophthalmology'),
(9, 'ENT'),
(10, 'Gastroenterology'),
(11, 'Gynecology'),
(12, 'Urology'),
(13, 'Oncology'),
(14, 'Pulmonology'),
(15, 'Nephrology');

-- Table: doctor
DROP TABLE IF EXISTS `doctor`;
CREATE TABLE `doctor` (
  `docid` int(11) NOT NULL AUTO_INCREMENT,
  `docemail` varchar(255) DEFAULT NULL,
  `docname` varchar(255) DEFAULT NULL,
  `docpassword` varchar(255) DEFAULT NULL,
  `docnic` varchar(15) DEFAULT NULL,
  `doctel` varchar(15) DEFAULT NULL,
  `specialties` int(2) DEFAULT NULL,
  `docstatus` int(1) DEFAULT 1,
  PRIMARY KEY (`docid`),
  KEY `specialties` (`specialties`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;

INSERT INTO `doctor` VALUES
(1, 'doctor@edoc.com', 'Dr. John Smith', '123', '000000000', '0110000000', 1, 1);

-- Table: patient
DROP TABLE IF EXISTS `patient`;
CREATE TABLE `patient` (
  `pid` int(11) NOT NULL AUTO_INCREMENT,
  `pemail` varchar(255) DEFAULT NULL,
  `pname` varchar(255) DEFAULT NULL,
  `ppassword` varchar(255) DEFAULT NULL,
  `paddress` varchar(255) DEFAULT NULL,
  `pnic` varchar(15) DEFAULT NULL,
  `pdob` date DEFAULT NULL,
  `ptel` varchar(15) DEFAULT NULL,
  `pstatus` int(1) DEFAULT 1,
  PRIMARY KEY (`pid`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;

INSERT INTO `patient` VALUES
(1, 'patient@edoc.com', 'John Doe', '123', '123 Main St, City', '0000000000', '1990-01-01', '0120000000', 1);

-- Table: schedule
DROP TABLE IF EXISTS `schedule`;
CREATE TABLE `schedule` (
  `scheduleid` int(11) NOT NULL AUTO_INCREMENT,
  `docid` int(11) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `scheduledate` date DEFAULT NULL,
  `scheduletime` time DEFAULT NULL,
  `nop` int(4) DEFAULT NULL,
  `schedstatus` int(1) DEFAULT 1,
  PRIMARY KEY (`scheduleid`),
  KEY `docid` (`docid`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;

INSERT INTO `schedule` VALUES
(1, 1, 'General Consultation', '2026-02-20', '10:00:00', 10, 1);

-- Table: appointment
DROP TABLE IF EXISTS `appointment`;
CREATE TABLE `appointment` (
  `appoid` int(11) NOT NULL AUTO_INCREMENT,
  `pid` int(10) DEFAULT NULL,
  `apponum` int(3) DEFAULT NULL,
  `scheduleid` int(10) DEFAULT NULL,
  `appodate` date DEFAULT NULL,
  `appstatus` varchar(20) DEFAULT 'Pending',
  `appotime` time DEFAULT NULL,
  PRIMARY KEY (`appoid`),
  KEY `pid` (`pid`),
  KEY `scheduleid` (`scheduleid`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;

INSERT INTO `appointment` VALUES
(1, 1, 1, 1, '2026-02-20', 'Confirmed', '10:00:00');

-- Table: medical_record
DROP TABLE IF EXISTS `medical_record`;
CREATE TABLE `medical_record` (
  `recordid` int(11) NOT NULL AUTO_INCREMENT,
  `pid` int(11) DEFAULT NULL,
  `docid` int(11) DEFAULT NULL,
  `appodate` date DEFAULT NULL,
  `diagnosis` text DEFAULT NULL,
  `prescription` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `recorddate` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`recordid`),
  KEY `pid` (`pid`),
  KEY `docid` (`docid`)
) ENGINE=MyISAM AUTO_INCREMENT=1 DEFAULT CHARSET=latin1;

-- Table: billing
DROP TABLE IF EXISTS `billing`;
CREATE TABLE `billing` (
  `billid` int(11) NOT NULL AUTO_INCREMENT,
  `pid` int(11) DEFAULT NULL,
  `billdate` date DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `billstatus` varchar(20) DEFAULT 'Pending',
  `description` text DEFAULT NULL,
  PRIMARY KEY (`billid`),
  KEY `pid` (`pid`)
) ENGINE=MyISAM AUTO_INCREMENT=1 DEFAULT CHARSET=latin1;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

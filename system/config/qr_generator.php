<?php
// QR Code Generator using Google Chart API

function generateQRCode($data, $filename = null) {
    // Create QR code URL using Google Charts API
    $qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . urlencode($data);
    
    if ($filename) {
        $filepath = "../qr_codes/" . $filename . ".png";
        $full_path = __DIR__ . "/../qr_codes/" . $filename . ".png";
        
        // Download and save QR code
        $qr_image = file_get_contents($qr_url);
        if ($qr_image) {
            file_put_contents($full_path, $qr_image);
            return $filepath;
        }
    }
    
    return $qr_url;
}

function getQRCodePath($pid) {
    return "qr_codes/patient_" . $pid . ".png";
}

function createPatientQRCode($pid, $pname, $pemail) {
    // Create QR data with patient info
    $qr_data = "HMS|PID:" . $pid . "|NAME:" . urlencode($pname) . "|EMAIL:" . $pemail;
    
    $filename = "patient_" . $pid;
    return generateQRCode($qr_data, $filename);
}
?>

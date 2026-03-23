<?php
require_once 'php/config.php';

try {
    // 1. Add URL column
    try {
        $pdo->exec("ALTER TABLE services ADD COLUMN url VARCHAR(255) NULL AFTER category");
        echo "Added url column.\n";
    } catch(PDOException $e) { /* Column might exist */ }
    
    // 2. Update Official URLs
    $updates = [
        ['uidai.gov.in', 'Aadhaar Enrollment'],
        ['pan.utiitsl.com', 'PAN Card Application'],
        ['parivahan.gov.in', 'Driving License'],
        ['passportindia.gov.in', 'Passport Services'],
        ['nsap.nic.in', 'Old Age Pension'],
        ['scholarships.gov.in', 'Student Scholarship'],
        ['voters.eci.gov.in', 'Voter ID'],
        ['pgportal.gov.in', 'Complaint Registration']
    ];
    
    $stmt = $pdo->prepare("UPDATE services SET url = ? WHERE service_name = ?");
    foreach($updates as $u) {
        $stmt->execute([$u[0], $u[1]]);
    }
    echo "Services updated with official URLs.\n";
    
} catch(PDOException $e) { 
    echo "Error: " . $e->getMessage() . "\n";
}
?>

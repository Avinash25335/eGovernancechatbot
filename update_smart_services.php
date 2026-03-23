<?php
require_once 'php/config.php';

try {
    // Update core services with detailed "Smart Assistant" information
    $detailed_services = [
        'Aadhaar Enrollment' => [
            'description' => "<b>Requirements:</b> Physical presence required for biometrics.<br><b>Fees:</b> Free (New), ₹50 (Update).<br><b>Documents:</b> PoI (Passport/Voter ID), PoA (Ration Card/Bank Statement).",
            'keywords' => 'aadhaar, addhar, aadhar card, new aadhaar, enrollment, biometric'
        ],
        'PAN Card Application' => [
            'description' => "<b>Requirements:</b> Digital or Physical application.<br><b>Fees:</b> ₹107 (India), ₹1017 (Foreign).<br><b>Documents:</b> Aadhaar Card, Passport size photos, Proof of Birth.",
            'keywords' => 'pan, pan card, new pan, apply pan, income tax, utiitsl, nsdl'
        ],
        'Driving License' => [
            'description' => "<b>Requirements:</b> Physical test required at RTO.<br><b>Fees:</b> ₹200 (Learner), ₹700 (Permanent).<br><b>Documents:</b> Learner License, Age proof, Address proof, Form 1.",
            'keywords' => 'driving license, dl, learner license, rc, vehicle, rto'
        ],
        'Passport Services' => [
            'description' => "<b>Requirements:</b> Biometric & Document verification at PSK.<br><b>Fees:</b> ₹1500 (Fresh/Reissue), ₹2000 (Tatkaal).<br><b>Documents:</b> Aadhaar, Old Passport (if re-issue), Marriage Certificate (if applicable).",
            'keywords' => 'passport, fresh passport, reissue passport, psk, biometric, verification'
        ],
        'Complaint Registration' => [
            'description' => "<b>Civic Issues:</b> We handle road damage, street lights, and sanitation. <br><b>Process:</b> Lodge ticket -> Dept Verification -> Resolution.",
            'keywords' => 'complaint, grievance, lodge complaint, issue, road, street light, pothole'
        ]
    ];

    $stmt = $pdo->prepare("UPDATE services SET description = ?, keywords = ? WHERE service_name = ?");
    foreach ($detailed_services as $name => $info) {
        $stmt->execute([$info['description'], $info['keywords'], $name]);
    }
    
    echo "Successfully updated services with detailed information.\n";
} catch(PDOException $e) { 
    echo "Error updating services: " . $e->getMessage() . "\n";
}
?>

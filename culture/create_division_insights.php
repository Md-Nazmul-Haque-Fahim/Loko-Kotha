<?php
session_start();
require_once 'config.php'; // Include the database connection file

header('Content-Type: application/json');

// Check if the user is logged in (session exists)
if (!isset($_SESSION['user_id'])) {
    echo json_encode(["success" => false, "message" => "User not authenticated"]);
    exit;
}

// Get the raw POST data from the body
$data = json_decode(file_get_contents("php://input"), true);

// Validate incoming data
if (!isset($data['division']) || !isset($data['dialects']) || !isset($data['festivals'])) {
    echo json_encode(["success" => false, "message" => "Missing required fields"]);
    exit;
}

// Prepare the fields
$division = $data['division'];

// Convert dialects array to a string
$dialects = implode(", ", array_map(function($dialect) {
    return $dialect['term'] . " (" . $dialect['meaning'] . ")";
}, $data['dialects'])); 

// Handle festivals: Convert festivals to a formatted string
$festivals = implode(", ", array_map(function($festival) {
    // Format each festival as "name: description, date: [date]"
    $festival_name = isset($festival['name']) ? $festival['name'] : '';
    $festival_description = isset($festival['description']) ? $festival['description'] : '';
    $festival_date = isset($festival['date']) ? $festival['date'] : 'No Date Provided'; // If no date is provided, use "No Date Provided"
    
    // Return the formatted festival
    return "{$festival_name}: {$festival_description}, Date: {$festival_date}";
}, $data['festivals'])); 

// Optional fields
$historical_facts = isset($data['historical_facts']) ? implode(", ", $data['historical_facts']) : null;
$notable_figures = isset($data['notable_figures']) ? implode(", ", array_map(function($figure) {
    return $figure['name'] . " (" . $figure['description'] . ")";
}, $data['notable_figures'])) : null;
$images = isset($data['images']) ? implode(", ", $data['images']) : null;

// SQL query to insert a new division insight entry
$sql = "INSERT INTO dialect_map (division, dialects, festivals, historical_facts, notable_figures, images) 
        VALUES (?, ?, ?, ?, ?, ?)";

// Prepare and bind parameters
if ($stmt = $conn->prepare($sql)) {
    // Bind the parameters (s = string, i = integer, etc.)
    $stmt->bind_param("ssssss", $division, $dialects, $festivals, $historical_facts, $notable_figures, $images);

    // Execute the query
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Division insights created successfully"]);
    } else {
        echo json_encode(["success" => false, "message" => "Error executing query: " . $stmt->error]);
    }

    // Close the statement
    $stmt->close();
} else {
    echo json_encode(["success" => false, "message" => "Error preparing SQL query"]);
}

$conn->close();
?>

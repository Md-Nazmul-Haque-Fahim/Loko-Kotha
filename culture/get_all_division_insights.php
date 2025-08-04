<?php
session_start();
require_once 'config.php'; // Include the database connection file

header('Content-Type: application/json');

// Check if the user is logged in (session exists)
if (!isset($_SESSION['user_id'])) {
    echo json_encode(["success" => false, "message" => "User not authenticated"]);
    exit;
}

// Prepare SQL query to fetch all division insights
$sql = "SELECT id, division, dialects, festivals, historical_facts, notable_figures, images
        FROM dialect_map 
        ORDER BY id DESC"; // Fetch all division insights ordered by ID

// Execute the query
if ($stmt = $conn->prepare($sql)) {
    $stmt->execute();
    $result = $stmt->get_result();

    // Check if any division insights exist
    if ($result->num_rows > 0) {
        $insight_data = [];

        // Fetch each record and format the data
        while ($row = $result->fetch_assoc()) {
            // Initialize arrays to avoid undefined array key errors
            $dialects = [];
            $festivals = [];
            $historical_facts = [];
            $notable_figures = [];
            $images = [];

            // Handle dialects: Check if data exists before exploding
            if (!empty($row['dialects'])) {
                // Split the string into dialect objects
                $dialectArray = explode(", ", $row['dialects']);
                foreach ($dialectArray as $dialect) {
                    $term_and_meaning = explode(":", $dialect); // Split term and meaning by ":"
                    $term = isset($term_and_meaning[0]) ? trim($term_and_meaning[0]) : '';
                    $meaning = isset($term_and_meaning[1]) ? trim($term_and_meaning[1]) : '';
                    $dialects[] = [
                        "term" => $term,
                        "meaning" => $meaning
                    ];
                }
            }

            // Handle festivals: Process the festivals string
            if (!empty($row['festivals'])) {
                // Split the festivals string into individual festivals
                $festivalArray = explode(", ", $row['festivals']);
                foreach ($festivalArray as $festival) {
                    // Split festival name and details
                    $festivalParts = explode(", Date: ", $festival); // Split by date
                    if (count($festivalParts) > 1) {
                        $festivalDetails = explode(": ", $festivalParts[0]);
                        $festival_name = isset($festivalDetails[0]) ? trim($festivalDetails[0]) : '';
                        $festival_description = isset($festivalDetails[1]) ? trim($festivalDetails[1]) : '';
                        $festival_date = isset($festivalParts[1]) ? trim($festivalParts[1]) : '';

                        $festivals[] = [
                            "name" => $festival_name,
                            "description" => $festival_description,
                            "date" => $festival_date
                        ];
                    }
                }
            }

            // Handle historical facts: Check if data exists before exploding
            if (!empty($row['historical_facts'])) {
                $historical_facts = explode(", ", $row['historical_facts']);
            }

            // Handle notable figures: Check if data exists before exploding
            if (!empty($row['notable_figures'])) {
                $figureArray = explode(", ", $row['notable_figures']);
                foreach ($figureArray as $figure) {
                    $figureParts = explode(":", $figure); // Split name and description by ":"
                    $name = isset($figureParts[0]) ? trim($figureParts[0]) : '';
                    $description = isset($figureParts[1]) ? trim($figureParts[1]) : '';
                    $notable_figures[] = [
                        "name" => $name,
                        "description" => $description
                    ];
                }
            }

            // Handle images: Check if data exists before exploding
            if (!empty($row['images'])) {
                $images = explode(", ", $row['images']);
            }

            // Add the division insight data to the result array
            $insight_data[] = [
                "division" => $row['division'],
                "dialects" => $dialects,
                "festivals" => $festivals,
                "historical_facts" => $historical_facts,
                "notable_figures" => $notable_figures,
                "images" => $images
            ];
        }

        // Return the data as a JSON response
        echo json_encode(["success" => true, "data" => $insight_data]);
    } else {
        echo json_encode(["success" => false, "message" => "No division insights found"]);
    }

    // Close the statement
    $stmt->close();
} else {
    echo json_encode(["success" => false, "message" => "Error preparing SQL query: " . $conn->error]);
}

$conn->close();
?>

<?php
// Include database connection
include('db_connect.php');

// Handle form submission to insert threshold data into the database
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_threshold'])) {
    // Collect the data from the form
    $question = $_POST['question'];
    $co = $_POST['co'];
    $min_percentage = $_POST['min_percentage'];
    $max_percentage = $_POST['max_percentage'];
    $mod_percentage = $_POST['mod_percentage'];

    // Insert the data into the threshold table
    $insert_query = "INSERT INTO threshold (question, co, min_percentage, max_percentage, mod_percentage) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($insert_query);
    $stmt->bind_param('ssddd', $question, $co, $min_percentage, $max_percentage, $mod_percentage);
    if ($stmt->execute()) {
        $message = "Threshold data has been successfully added!";
    } else {
        $message = "Error inserting threshold data!";
    }
}

// Fetch course outcomes (COs) for each question from course_outcome_mapping
$query = "SELECT * FROM course_outcome_mapping";
$co_result = $conn->query($query);
$course_outcomes = [];
if ($co_result && $co_result->num_rows > 0) {
    while ($row = $co_result->fetch_assoc()) {
        $course_outcomes[] = $row;
    }
} else {
    echo "No course outcome data found.";
    exit();
}

// Fetch student evaluation data
$marks_query = "SELECT * FROM student_evaluation";
$marks_result = $conn->query($marks_query);
$students = [];
if ($marks_result && $marks_result->num_rows > 0) {
    while ($row = $marks_result->fetch_assoc()) {
        $students[] = $row;
    }
} else {
    echo "No student data found.";
    exit();
}

// Process student attainment levels based on the thresholds
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_threshold'])) {
    $attainment_data = [];

    // Loop through each student
    foreach ($students as $student) {
        $student_attainment = [];

        // Loop through each question in course outcome mapping
        foreach ($course_outcomes as $co) {
            // Iterate over each question dynamically (1A, 1B, 1C, etc.)
            foreach (['1A', '1B', '1C', '2A', '2B', '2C', '3A', '3B', '3C', '4A', '4B', '4C'] as $question) {
                // Fetch the course outcome for the specific question (e.g., 1A)
                $co_code = $co[$question];

                // Fetch the marks for the student in this question
                $marks = isset($student[$question]) ? $student[$question] : 0; // Default to 0 if no marks are available

                // Calculate the percentage for the question
                $percentage = ($marks / 5) * 100;  // Assuming max mark per question is 5

                // Get the threshold values for the question (from the threshold table)
                $threshold = isset($threshold_data[$question]) ? $threshold_data[$question] : null;

                if ($threshold) {
                    $min_percentage = $threshold['min_percentage'];
                    $moderate_percentage = $threshold['mod_percentage'];
                    $max_percentage = $threshold['max_percentage'];

                    // Determine the attainment level based on proximity to the thresholds
                    if (abs($percentage - $max_percentage) <= abs($percentage - $moderate_percentage) && abs($percentage - $max_percentage) <= abs($percentage - $min_percentage)) {
                        $attainment_level = 3;  // Closer to max
                    } elseif (abs($percentage - $moderate_percentage) <= abs($percentage - $min_percentage)) {
                        $attainment_level = 2;  // Closer to moderate
                    } else {
                        $attainment_level = 1;  // Closer to min
                    }

                    // Add the question data to the student's attainment
                    $student_attainment[] = [
                        'question' => $question,
                        'co' => $co_code,
                        'percentage' => $percentage,
                        'attainment_level' => $attainment_level
                    ];
                }
            }
        }
        $attainment_data[] = [
            'student_name' => $student['student_name'],
            'usn' => $student['usn'],
            'attainment' => $student_attainment
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CO Attainment</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        h2 {
            text-align: center;
            color: #5f9ea0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }

        table th, table td {
            padding: 10px;
            border: 1px solid #ddd;
            text-align: center;
        }

        table th {
            background-color: #5f9ea0;
            color: #fff;
        }

        .attainment-level-3 { background-color: #c8e6c9; }
        .attainment-level-2 { background-color: #fff9c4; }
        .attainment-level-1 { background-color: #ffccbc; }

        form {
            margin: 20px 0;
            padding: 20px;
            background: #f9f9f9;
            border-radius: 8px;
        }

        form input, form button {
            padding: 8px;
            margin: 10px;
            width: 200px;
        }

        form button {
            background-color: #5f9ea0;
            color: white;
            cursor: pointer;
        }

        form h3 {
            color: #333;
            font-size: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>CO Attainment Table</h2>

        <!-- Display a message after submitting threshold data -->
        <?php if (isset($message)) echo "<p>$message</p>"; ?>

        <!-- Form for entering threshold data -->
        <form method="POST">
            <h3>Enter Threshold Data</h3>
            <input type="text" name="question" placeholder="Question (e.g., 1A)" required>
            <input type="text" name="co" placeholder="Course Outcome (e.g., CO1)" required>
            <input type="number" name="min_percentage" placeholder="Min Percentage" required step="0.01">
            <input type="number" name="max_percentage" placeholder="Max Percentage" required step="0.01">
            <input type="number" name="mod_percentage" placeholder="Moderate Percentage" required step="0.01">
            <button type="submit" name="submit_threshold">Submit Threshold</button>
        </form>

        <!-- Display attainment data if available -->
        <?php if (!empty($attainment_data)): ?>
            <?php foreach ($attainment_data as $student): ?>
                <h3><?php echo "{$student['student_name']} ({$student['usn']})"; ?></h3>
                <table>
                    <thead>
                        <tr>
                            <th>Question</th>
                            <th>CO</th>
                            <th>Percentage (%)</th>
                            <th>Attainment Level</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($student['attainment'] as $attainment): ?>
                            <tr class="attainment-level-<?php echo $attainment['attainment_level']; ?>">
                                <td><?php echo $attainment['question']; ?></td>
                                <td><?php echo $attainment['co']; ?></td>
                                <td><?php echo number_format($attainment['percentage'], 2); ?></td>
                                <td><?php echo $attainment['attainment_level']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>

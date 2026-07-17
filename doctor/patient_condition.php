<?php
include('../db.php');


if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}
function fetchPatientConditions($conn) {
    $sql = "SELECT p.firstname, c.timestamp, c.condition_text
            FROM patient_conditions c
            JOIN patients p ON c.patient_id = p.patient_id
            ORDER BY c.timestamp DESC";
    
    $result = mysqli_query($conn, $sql);
    return mysqli_fetch_all($result, MYSQLI_ASSOC);
}
?>

<?php
// Fetch the data
$conditions = fetchPatientConditions($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Conditions</title>
    <style>
        /* Adding some basic table styling */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        table, th, td {
            border: 1px solid #ddd;
            padding: 8px;
        }
        th {
            background-color: #f2f2f2;
            text-align: left;
        }
    </style>
</head>
<body>
    <h1>Patient Conditions</h1>
    <table>
        <thead>
            <tr>
                <th>Patient Name</th>
                <th>Date</th>
                <th>Hour</th>
                <th>Condition</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($conditions as $condition): ?>
            <tr>
                <td><?php echo htmlspecialchars($condition['firstname']); ?></td>
                <td><?php echo date('Y-m-d', strtotime($condition['timestamp'])); ?></td>
                <td><?php echo date('H:i', strtotime($condition['timestamp'])); ?></td>
                <td><?php echo htmlspecialchars($condition['condition_text']); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
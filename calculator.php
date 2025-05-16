<?php
session_start();

// Initialize or load history
if (!isset($_SESSION['history'])) {
    $_SESSION['history'] = [];
}

// Process form submission
$failure_rate = $mttf = $reliability = null;
$total_hours = $num_failures = $operating_time = $shape = $scale = 0;
$distribution = $_POST['distribution'] ?? 'exponential';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['calculate'])) {
    $total_hours = floatval($_POST['total_hours']);
    $num_failures = floatval($_POST['num_failures']);
    $operating_time = floatval($_POST['operating_time']);
    $shape = floatval($_POST['shape']);
    $scale = floatval($_POST['scale']);
    $distribution = $_POST['distribution'];

    if ($total_hours > 0 && $num_failures >= 0) {
        $failure_rate = $num_failures / $total_hours;
        $mttf = $total_hours / ($num_failures > 0 ? $num_failures : 1);
        $time = $operating_time > 0 ? $operating_time : $mttf;

        switch ($distribution) {
            case 'exponential':
                $reliability = exp(-$failure_rate * $time);
                break;
            case 'gamma':
                if ($shape > 0 && $scale > 0) {
                    $reliability = 1 - gammainc($time / $scale, $shape); // Approximation
                }
                break;
            case 'normal':
                if ($mttf > 0 && $scale > 0) {
                    $reliability = 1 - (1 + erf(($time - $mttf) / ($scale * sqrt(2)))) / 2; // Approximation
                }
                break;
            case 'weibull':
                if ($shape > 0 && $scale > 0) {
                    $reliability = exp(-pow($time / $scale, $shape));
                }
                break;
            default:
                $reliability = exp(-$failure_rate * $time);
        }

        // Store in history
        $history_entry = [
            'time' => date('Y-m-d H:i:s'),
            'distribution' => $distribution,
            'failure_rate' => $failure_rate,
            'mttf' => $mttf,
            'reliability' => $reliability,
            'time_input' => $time
        ];
        $_SESSION['history'][] = $history_entry;
    }
}

// Simplified approximations
function gammainc($x, $a) { return $x > 0 && $a > 0 ? 1 - exp(-$x) * pow($x, $a-1) / gamma($a) : 0; }
function erf($x) { return 2 / sqrt(M_PI) * $x - $x * pow(1 - exp(-$x * $x), 2); }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reliability Analysis Calculator</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            background: linear-gradient(135deg, #e0f7fa, #ffffff);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #2c3e50;
        }
        .header {
            background-color: #2980b9;
            color: white;
            padding: 30px 0;
            border-radius: 0 0 15px 15px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            animation: slideDown 1s ease-out;
        }
        @keyframes slideDown {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        .card {
            background: white;
            border: none;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.12);
        }
        .form-control:focus {
            border-color: #2980b9;
            box-shadow: 0 0 8px rgba(41, 128, 185, 0.5);
        }
        .btn-custom {
            background-color: #2980b9;
            color: white;
            padding: 10px 20px;
            border-radius: 25px;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }
        .btn-custom:hover {
            background-color: #2471a3;
            transform: scale(1.05);
        }
        .result-text {
            font-size: 1.2rem;
            color: #2980b9;
        }
        .chart-box {
            height: 200px;
            background-color: #f0f4f8;
            border: 1px solid #ddd;
            border-radius: 10px;
            padding: 10px;
            margin-top: 15px;
        }
    </style>
</head>
<body class="container mx-auto mt-8 p-4">
    <div class="header text-center">
        <h1 class="text-5xl font-bold">Reliability Analysis Calculator</h1>
        <p class="mt-2 text-lg">Date: <?php echo date('l, F d, Y h:i A T'); ?> <!-- 02:19 PM EEST on Friday, May 16, 2025 --></p>
    </div>

    <div class="card mt-6">
        <h2 class="text-3xl font-semibold text-gray-800">Input Device Data</h2>
        <p class="mt-4 text-gray-600">
            Enter data to analyze reliability. Select a distribution and provide parameters.<br>
            - <strong>Total Hours:</strong> Cumulative operating time.<br>
            - <strong>Failures:</strong> Number of failures.<br>
            - <strong>Operating Time:</strong> Daily usage (optional).<br>
            - <strong>Shape/Scale:</strong> For Gamma, Normal, Weibull.
        </p>
        <form method="POST" class="mt-4">
            <div class="mb-4">
                <label class="form-label text-gray-800">Distribution</label>
                <select name="distribution" class="form-select w-full p-2 border rounded">
                    <option value="exponential" <?php echo $distribution === 'exponential' ? 'selected' : ''; ?>>Exponential</option>
                    <option value="gamma" <?php echo $distribution === 'gamma' ? 'selected' : ''; ?>>Gamma</option>
                    <option value="normal" <?php echo $distribution === 'normal' ? 'selected' : ''; ?>>Normal</option>
                    <option value="weibull" <?php echo $distribution === 'weibull' ? 'selected' : ''; ?>>Weibull</option>
                </select>
            </div>
            <div class="mb-4">
                <label class="form-label text-gray-800">Total Operating Hours</label>
                <input type="number" name="total_hours" class="form-control w-full p-2 border rounded" step="0.01" value="<?php echo $total_hours; ?>" required>
            </div>
            <div class="mb-4">
                <label class="form-label text-gray-800">Number of Failures</label>
                <input type="number" name="num_failures" class="form-control w-full p-2 border rounded" step="0.01" value="<?php echo $num_failures; ?>" required>
            </div>
            <div class="mb-4">
                <label class="form-label text-gray-800">Operating Time per Day (hours)</label>
                <input type="number" name="operating_time" class="form-control w-full p-2 border rounded" step="0.01" value="<?php echo $operating_time; ?>">
            </div>
            <div class="mb-4">
                <label class="form-label text-gray-800">Shape Parameter (if applicable)</label>
                <input type="number" name="shape" class="form-control w-full p-2 border rounded" step="0.01" value="<?php echo $shape; ?>">
            </div>
            <div class="mb-4">
                <label class="form-label text-gray-800">Scale Parameter (if applicable)</label>
                <input type="number" name="scale" class="form-control w-full p-2 border rounded" step="0.01" value="<?php echo $scale; ?>">
            </div>
            <button type="submit" name="calculate" class="btn-custom px-6 py-3 rounded">Calculate</button>
        </form>
    </div>

    <?php if (isset($_POST['calculate']) && $failure_rate !== null): ?>
        <div class="card mt-6">
            <h2 class="text-3xl font-semibold text-gray-800">Results</h2>
            <p class="mt-4 result-text">
                - <strong>Failure Rate:</strong> <?php echo number_format($failure_rate, 6); ?> failures/hour<br>
                - <strong>Mean Time To Failure (MTTF):</strong> <?php echo number_format($mttf, 2); ?> hours<br>
                - <strong>Reliability (R(t)):</strong> <?php echo number_format($reliability, 4); ?> (at t = <?php echo $time; ?> hours)<br>
                <?php if ($operating_time > 0): ?>
                    - <strong>Estimated Days to Failure:</strong> <?php echo number_format($mttf / $operating_time, 2); ?> days
                <?php endif; ?>
            </p>
            <div class="chart-box mt-4">
                <p class="text-gray-600 text-center">Simplified Reliability Chart (Placeholder)</p>
                <!-- Add Chart.js or similar library for actual visualization -->
            </div>
            <a href="#" class="btn-custom mt-4 px-6 py-3 rounded" onclick="downloadReport()">Download Report</a>
            <script>
                function downloadReport() {
                    const data = `Reliability Analysis Report\nDate: <?php echo date('Y-m-d H:i:s'); ?>\nDistribution: <?php echo $distribution; ?>\nFailure Rate: <?php echo number_format($failure_rate, 6); ?> failures/hour\nMTTF: <?php echo number_format($mttf, 2); ?> hours\nReliability: <?php echo number_format($reliability, 4); ?>\n`;
                    const blob = new Blob([data], { type: 'text/plain' });
                    const url = window.URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = 'reliability_report.txt';
                    a.click();
                }
            </script>
        </div>
    <?php endif; ?>

    <div class="card mt-6">
        <h2 class="text-3xl font-semibold text-gray-800">Calculation History</h2>
        <?php if (!empty($_SESSION['history'])): ?>
            <ul class="mt-4 text-gray-600 list-disc list-inside space-y-2">
                <?php foreach (array_slice($_SESSION['history'], -5) as $entry): ?>
                    <li>
                        <?php echo $entry['time']; ?> - <?php echo ucfirst($entry['distribution']); ?>: 
                        MTTF = <?php echo number_format($entry['mttf'], 2); ?>h, 
                        Reliability = <?php echo number_format($entry['reliability'], 4); ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="mt-4 text-gray-600">No history available yet.</p>
        <?php endif; ?>
    </div>

    <div class="card mt-6">
        <h2 class="text-3xl font-semibold text-gray-800">Guidance</h2>
        <p class="mt-4 text-gray-600 leading-relaxed">
            - Use precise data for accurate results.<br>
            - Adjust shape/scale for Gamma, Normal, or Weibull.<br>
            - Download reports for documentation.<br>
            - Consult an expert for complex analyses.
        </p>
        <a href="index.php" class="btn-custom mt-4 px-6 py-3 rounded">Back to Overview</a>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>